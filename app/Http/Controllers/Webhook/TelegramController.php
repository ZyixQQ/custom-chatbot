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
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramController extends Controller
{
    public function __construct(
        private ChatEngine $engine,
        private ChannelSender $sender,
    ) {}

    /**
     * Telegram bot'a gelen güncelleme (POST)
     * URL: /webhook/telegram/{chatbot_id}
     */
    public function handle(Request $request, string $chatbot_id): Response
    {
        $chatbot = Chatbot::find($chatbot_id);
        if (! $chatbot || ! $chatbot->tg_bot_token) {
            return response('', 200);
        }

        $update = $request->input('message');
        if (empty($update['text']) || empty($update['chat']['id'])) {
            return response('', 200); // Sadece metin mesajları işle
        }

        $chatId  = (string) $update['chat']['id'];
        $text    = $update['text'];
        $msgId   = (string) $update['message_id'];

        // Komutları yoksay (/start vb.)
        if (str_starts_with($text, '/')) {
            $this->sendTelegram($chatbot->tg_bot_token, $chatId, 'Merhaba! Size nasıl yardımcı olabilirim?');
            return response('', 200);
        }

        // Duplicate koruması
        if (ChatbotMessage::where('wa_message_id', 'tg:' . $msgId)->exists()) {
            return response('', 200);
        }

        try {
            $conversation = $this->engine->findOrCreateConversation($chatbot, 'tg', $chatId);

            ChatbotMessage::create([
                'conversation_id' => $conversation->id,
                'chatbot_id'      => $chatbot->id,
                'role'            => 'user',
                'content'         => $text,
                'wa_message_id'   => 'tg:' . $msgId,
            ]);
            $conversation->increment('message_count');
            $conversation->increment('unread_agent');
            $conversation->update(['last_message_at' => now()]);

            $analytic = ChatbotAnalytic::firstOrCreate(['chatbot_id' => $chatbot->id, 'date' => today()]);
            $analytic->increment('total_messages');

            $this->handleMode($chatbot, $conversation, $text);
        } catch (\Throwable $e) {
            Log::error('Telegram webhook error', ['chatbot' => $chatbot_id, 'error' => $e->getMessage()]);
        }

        return response('', 200);
    }

    /**
     * Telegram webhook URL'ini kaydet (admin panelinden çağrılır)
     */
    public function register(Request $request, Chatbot $chatbot): \Illuminate\Http\JsonResponse
    {
        if (! $chatbot->tg_bot_token) {
            return response()->json(['error' => 'Token girilmemiş'], 422);
        }

        $webhookUrl = url("/api/webhook/telegram/{$chatbot->id}");

        $response = Http::post(
            "https://api.telegram.org/bot{$chatbot->tg_bot_token}/setWebhook",
            ['url' => $webhookUrl]
        );

        if ($response->successful() && $response->json('ok')) {
            return response()->json(['success' => true, 'webhook_url' => $webhookUrl]);
        }

        return response()->json(['error' => $response->json('description') ?? 'Bilinmeyen hata'], 422);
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

    private function sendTelegram(string $token, string $chatId, string $text): void
    {
        Http::post("https://api.telegram.org/bot{$token}/sendMessage", [
            'chat_id' => $chatId,
            'text'    => $text,
        ]);
    }
}
