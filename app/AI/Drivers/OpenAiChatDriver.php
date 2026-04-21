<?php

namespace App\AI\Drivers;

use App\AI\Contracts\ChatProviderContract;
use OpenAI\Laravel\Facades\OpenAI;

class OpenAiChatDriver implements ChatProviderContract
{
    public function complete(string $systemPrompt, array $messages, int $maxTokens): string
    {
        $allMessages = array_merge(
            [['role' => 'system', 'content' => $systemPrompt]],
            $messages
        );

        $response = OpenAI::chat()->create([
            'model'       => config('ai.openai_model'),
            'max_tokens'  => $maxTokens,
            'temperature' => config('chatbot.temperature'),
            'messages'    => $allMessages,
        ]);

        return $response->choices[0]->message->content;
    }
}
