<?php

namespace App\Console\Commands;

use App\Jobs\ProcessChatbotSource;
use App\Models\ChatbotSource;
use Illuminate\Console\Command;

class RefreshSources extends Command
{
    protected $signature   = 'chatbot:refresh-sources';
    protected $description = 'Re-sync URL sources whose refresh_hours interval has elapsed';

    public function handle(): void
    {
        $sources = ChatbotSource::where('type', 'url')
            ->whereNotNull('refresh_hours')
            ->where('status', 'ready')
            ->get()
            ->filter(function ($source) {
                if (! $source->last_synced_at) return true;
                return $source->last_synced_at->addHours($source->refresh_hours)->isPast();
            });

        foreach ($sources as $source) {
            $source->update(['status' => 'pending']);
            ProcessChatbotSource::dispatch($source);
            $this->line("Queued: {$source->title} ({$source->id})");
        }

        $this->info("Refreshed {$sources->count()} source(s).");
    }
}
