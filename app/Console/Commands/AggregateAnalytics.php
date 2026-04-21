<?php

namespace App\Console\Commands;

use App\Models\Chatbot;
use App\Models\ChatbotAnalytic;
use App\Models\ChatbotConversation;
use Illuminate\Console\Command;

class AggregateAnalytics extends Command
{
    protected $signature   = 'chatbot:aggregate-analytics {--date= : Belirli bir tarih için çalıştır (Y-m-d)}';
    protected $description = 'Chatbot analitik verilerini günlük olarak toplar';

    public function handle(): int
    {
        $date = $this->option('date')
            ? now()->parse($this->option('date'))->toDateString()
            : now()->subDay()->toDateString();

        $this->info("Analitik toplanıyor: {$date}");

        $chatbots = Chatbot::withTrashed()->get();

        foreach ($chatbots as $chatbot) {
            $conversations = ChatbotConversation::where('chatbot_id', $chatbot->id)
                ->whereDate('created_at', $date)
                ->get();

            $totalConversations = $conversations->count();
            $totalMessages      = $conversations->sum('message_count');
            $uniqueVisitors     = $conversations->unique('visitor_ip')->count();
            $botHandled         = $conversations->whereIn('status', ['bot', 'closed'])
                ->where('handled_by', null)->count();
            $agentHandled       = $conversations->where('handled_by', '!=', null)->count();

            ChatbotAnalytic::updateOrCreate(
                ['chatbot_id' => $chatbot->id, 'date' => $date],
                [
                    'total_conversations' => $totalConversations,
                    'total_messages'      => $totalMessages,
                    'unique_visitors'     => $uniqueVisitors,
                    'bot_handled'         => $botHandled,
                    'agent_handled'       => $agentHandled,
                ]
            );

            $this->line("  [{$chatbot->name}] {$totalConversations} konuşma, {$totalMessages} mesaj");
        }

        $this->info('Tamamlandı.');

        return self::SUCCESS;
    }
}
