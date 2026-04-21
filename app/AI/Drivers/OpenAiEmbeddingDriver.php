<?php

namespace App\AI\Drivers;

use App\AI\Contracts\EmbeddingProviderContract;
use OpenAI\Laravel\Facades\OpenAI;

class OpenAiEmbeddingDriver implements EmbeddingProviderContract
{
    public function embed(string $text): array
    {
        $response = OpenAI::embeddings()->create([
            'model' => config('ai.openai_embedding_model'),
            'input' => $text,
        ]);

        return $response->embeddings[0]->embedding;
    }
}
