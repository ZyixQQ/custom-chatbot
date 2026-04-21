<?php

namespace App\Notifications;

use App\Models\Chatbot;
use App\Models\ChatbotConversation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewConversationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ChatbotConversation $conversation,
        public Chatbot $chatbot
    ) {}

    public function via(object $notifiable): array
    {
        return $notifiable->notify_new_conversation ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $inboxUrl = route('admin.chatbots.inbox.show', [$this->chatbot, $this->conversation]);

        return (new MailMessage)
            ->subject("[{$this->chatbot->name}] Yeni konuşma başladı")
            ->greeting('Merhaba ' . $notifiable->name . ',')
            ->line("{$this->chatbot->name} botunuzda yeni bir konuşma başladı.")
            ->line('Ziyaretçi IP: ' . ($this->conversation->visitor_ip ?? 'bilinmiyor'))
            ->action('Gelen Kutusunu Aç', $inboxUrl)
            ->line('Bildirim tercihlerinizi ayarlar sayfasından değiştirebilirsiniz.');
    }
}
