<?php

namespace App\AI\Drivers;

use App\AI\Contracts\ChatProviderContract;
use Illuminate\Support\Facades\Http;

class ClaudeChatDriver implements ChatProviderContract
{
    public function complete(string $systemPrompt, array $messages, int $maxTokens): string
    {
        $response = Http::withHeaders([
            'x-api-key'         => config('ai.anthropic_api_key'),
            'anthropic-version' => '2023-06-01',
            'content-type'      => 'application/json',
        ])->post('https://api.anthropic.com/v1/messages', [
            'model'      => config('ai.anthropic_model'),
            'max_tokens' => $maxTokens,
            'system'     => $systemPrompt,
            'messages'   => $messages,
        ]);

        if ($response->failed()) {
            throw new \RuntimeException('Claude API error: ' . $response->status());
        }

        return $response->json('content.0.text');
    }
}
