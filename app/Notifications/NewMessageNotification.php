<?php

namespace App\Notifications;

use App\Models\Chatbot;
use App\Models\ChatbotConversation;
use App\Models\ChatbotMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewMessageNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ChatbotMessage $message,
        public ChatbotConversation $conversation,
        public Chatbot $chatbot
    ) {}

    public function via(object $notifiable): array
    {
        return $notifiable->notify_new_message ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $inboxUrl = route('admin.chatbots.inbox.show', [$this->chatbot, $this->conversation]);

        return (new MailMessage)
            ->subject("[{$this->chatbot->name}] Yeni mesaj")
            ->greeting('Merhaba ' . $notifiable->name . ',')
            ->line("{$this->chatbot->name} botunuzda yeni bir ziyaretçi mesajı var.")
            ->line('Mesaj: ' . \Illuminate\Support\Str::limit($this->message->content, 100))
            ->action('Yanıtla', $inboxUrl)
            ->line('Bildirim tercihlerinizi ayarlar sayfasından değiştirebilirsiniz.');
    }
}
