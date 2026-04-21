<?php

namespace App\AI\Drivers;

use App\AI\Contracts\EmbeddingProviderContract;
use Illuminate\Support\Facades\Http;

class VoyageEmbeddingDriver implements EmbeddingProviderContract
{
    public function embed(string $text): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . config('ai.voyage_api_key'),
            'content-type'  => 'application/json',
        ])->post('https://api.voyageai.com/v1/embeddings', [
            'model' => config('ai.voyage_embedding_model'),
            'input' => [$text],
        ]);

        if ($response->failed()) {
            throw new \RuntimeException('Voyage API error: ' . $response->status());
        }

        return $response->json('data.0.embedding');
    }
}
