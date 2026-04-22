<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\Chatbot;
use App\Models\ChatbotAnalytic;
use App\Models\ChatbotMessage;
use App\Services\ChannelSender;
use App\Services\ChatEngine;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class WhatsappController extends Controller
{
    public function __construct(
        private ChatEngine $engine,
        private ChannelSender $sender,
    ) {}

    /**
     * Meta webhook doğrulama (GET)
     */
    public function verify(Request $request, string $chatbot_id): Response
    {
        $chatbot = Chatbot::find($chatbot_id);

        if (! $chatbot
            || $request->query('hub_mode') !== 'subscribe'
            || $request->query('hub_verify_token') !== $chatbot->wa_verify_token
        ) {
            return response('Forbidden', 403);
        }

        return response($request->query('hub_challenge'), 200);
    }

    /**
     * Gelen WhatsApp mesajı (POST)
     */
    public function handle(Request $request, string $chatbot_id): Response
    {
        $chatbot = Chatbot::find($chatbot_id);
        if (! $chatbot || ! $chatbot->wa_phone_number_id || ! $chatbot->wa_access_token) {
            return response('', 200); // Meta her zaman 200 bekler
        }

        $entry = $request->input('entry.0.changes.0.value');
        if (empty($entry['messages'])) {
            return response('', 200);
        }

        $waMsg = $entry['messages'][0];
        if (($waMsg['type'] ?? '') !== 'text') {
            return response('', 200); // Sadece metin mesajları işle
        }

        $from    = $waMsg['from'];           // Gönderenin telefon numarası
        $text    = $waMsg['text']['body'];
        $msgId   = $waMsg['id'];

        // Aynı mesajı iki kez işleme — Meta bazen tekrar gönderir
        if (ChatbotMessage::where('wa_message_id', $msgId)->exists()) {
            return response('', 200);
        }

        try {
            $conversation = $this->engine->findOrCreateConversation($chatbot, 'wa', $from, $from);

            // Kullanıcı mesajını kaydet
            ChatbotMessage::create([
                'conversation_id' => $conversation->id,
                'chatbot_id'      => $chatbot->id,
                'role'            => 'user',
                'content'         => $text,
                'wa_message_id'   => $msgId,
            ]);
            $conversation->increment('message_count');
            $conversation->increment('unread_agent');
            $conversation->update(['last_message_at' => now()]);

            $analytic = ChatbotAnalytic::firstOrCreate(['chatbot_id' => $chatbot->id, 'date' => today()]);
            $analytic->increment('total_messages');

            $this->handleMode($chatbot, $conversation, $text);
        } catch (\Throwable $e) {
            Log::error('WhatsApp webhook error', ['chatbot' => $chatbot_id, 'error' => $e->getMessage()]);
        }

        return response('', 200);
    }

    private function handleMode(Chatbot $chatbot, $conversation, string $userMessage): void
    {
        match ($chatbot->mode) {
            'live'   => $this->sender->send($conversation, $chatbot, 'Mesajınız alındı, bir temsilci yakında yanıt verecek.'),
            'hybrid' => $this->handleHybrid($chatbot, $conversation, $userMessage),
            default  => $this->handleAi($chatbot, $conversation, $userMessage),
        };
    }

    private function handleAi(Chatbot $chatbot, $conversation, string $userMessage): void
    {
        [$reply] = $this->engine->reply($chatbot, $conversation, $userMessage);
        $this->sender->send($conversation, $chatbot, $reply);
    }

    private function handleHybrid(Chatbot $chatbot, $conversation, string $userMessage): void
    {
        // Temsilci zaten devralmışsa yanıt verme — inbox'tan gönderilecek
        if ($conversation->isHandledByAgent()) {
            return;
        }

        [$reply] = $this->engine->reply($chatbot, $conversation, $userMessage);

        $phrases   = $chatbot->handoff_trigger_phrases ?? [];
        $triggered = ! empty($phrases) && collect($phrases)->contains(
            fn ($p) => str_contains(mb_strtolower($userMessage), mb_strtolower($p))
        );

        if ($triggered) {
            $conversation->update(['status' => 'open']);
            $this->sender->send($conversation, $chatbot, $reply);
            $this->sender->send($conversation, $chatbot, 'Temsilciye bağlanıyorsunuz, lütfen bekleyin.');
        } else {
            $this->sender->send($conversation, $chatbot, $reply);
        }
    }
}
