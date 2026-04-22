<?php

namespace App\Services;

use App\Models\Chatbot;
use App\Models\ChatbotConversation;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ChannelSender
{
    /**
     * Konuşmanın geldiği kanala mesaj gönder.
     * Web widget için hiçbir şey yapma — polling zaten mesajı çeker.
     */
    public function send(ChatbotConversation $conversation, Chatbot $chatbot, string $message): void
    {
        match ($conversation->visitor_ua) {
            'wa' => $this->sendWhatsApp($chatbot, $conversation, $message),
            'tg' => $this->sendTelegram($chatbot, $conversation, $message),
            default => null,
        };
    }

    private function sendWhatsApp(Chatbot $chatbot, ChatbotConversation $conversation, string $message): void
    {
        if (! $chatbot->wa_phone_number_id || ! $chatbot->wa_access_token) {
            return;
        }

        // session_id formatı: "wa:{phone_number}"
        $to = ltrim(str_replace('wa:', '', $conversation->session_id), ':');

        try {
            Http::withToken($chatbot->wa_access_token)
                ->post("https://graph.facebook.com/v19.0/{$chatbot->wa_phone_number_id}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to'                => $to,
                    'type'              => 'text',
                    'text'              => ['body' => $message],
                ]);
        } catch (\Throwable $e) {
            Log::error('ChannelSender WhatsApp error', ['conversation' => $conversation->id, 'error' => $e->getMessage()]);
        }
    }

    private function sendTelegram(Chatbot $chatbot, ChatbotConversation $conversation, string $message): void
    {
        if (! $chatbot->tg_bot_token) {
            return;
        }

        // session_id formatı: "tg:{chat_id}"
        $chatId = ltrim(str_replace('tg:', '', $conversation->session_id), ':');

        try {
            Http::post("https://api.telegram.org/bot{$chatbot->tg_bot_token}/sendMessage", [
                'chat_id' => $chatId,
                'text'    => $message,
            ]);
        } catch (\Throwable $e) {
            Log::error('ChannelSender Telegram error', ['conversation' => $conversation->id, 'error' => $e->getMessage()]);
        }
    }
}
