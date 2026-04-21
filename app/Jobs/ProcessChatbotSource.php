<?php

namespace App\Jobs;

use App\Models\ChatbotSource;
use App\Services\RagService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessChatbotSource implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [30, 120, 300];

    public function __construct(public ChatbotSource $source)
    {
        $this->onQueue('sources');
    }

    public function handle(RagService $rag): void
    {
        $this->source->update(['status' => 'processing']);

        try {
            $rag->deleteChunks($this->source);
            $rag->processSource($this->source);
        } catch (Throwable $e) {
            $this->source->update([
                'status'        => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            Log::error('ProcessChatbotSource failed', [
                'source_id' => $this->source->id,
                'error'     => $e->getMessage(),
            ]);

            return;
        }

        $this->source->update([
            'status'         => 'ready',
            'last_synced_at' => now(),
        ]);
    }
}
