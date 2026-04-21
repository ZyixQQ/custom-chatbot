<?php

namespace App\Providers;

use App\Models\Chatbot;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use App\AI\Contracts\ChatProviderContract;
use App\AI\Contracts\EmbeddingProviderContract;
use App\AI\Drivers\ClaudeChatDriver;
use App\AI\Drivers\OpenAiChatDriver;
use App\AI\Drivers\OpenAiEmbeddingDriver;
use App\AI\Drivers\VoyageEmbeddingDriver;
use App\AI\Drivers\KeywordEmbeddingDriver;
use App\Services\RagService;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(RagService::class);
        $this->app->bind(ChatProviderContract::class, function () {
            return match (config('ai.chat_provider')) {
                'openai' => new OpenAiChatDriver(),
                default  => new ClaudeChatDriver(),
            };
        });

        $this->app->bind(EmbeddingProviderContract::class, function () {
            return match (config('ai.embedding_provider')) {
                'openai' => new OpenAiEmbeddingDriver(),
                'voyage' => new VoyageEmbeddingDriver(),
                default  => new KeywordEmbeddingDriver(),
            };
        });
    }

    public function boot(): void
    {
        RateLimiter::for('chat-api', function (Request $request) {
            $apiKey  = $request->route('api_key');
            $key     = $apiKey . '|' . $request->ip();
            $chatbot = Chatbot::where('api_key', $apiKey)->first();
            $limit   = match ($chatbot?->user?->plan) {
                'starter'    => 60,
                'pro'        => 120,
                'enterprise' => 300,
                default      => config('chatbot.rate_limit_per_minute', 30),
            };
            return Limit::perMinute($limit)->by($key);
        });

        RateLimiter::for('chat-poll', function (Request $request) {
            $key = ($request->input('session_id') ?? $request->ip());
            return Limit::perMinute(20)->by($key);
        });
    }
}
