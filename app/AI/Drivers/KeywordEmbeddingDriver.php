<?php

namespace App\AI\Drivers;

use App\AI\Contracts\EmbeddingProviderContract;

class KeywordEmbeddingDriver implements EmbeddingProviderContract
{
    public function embed(string $text): array
    {
        return [];
    }
}
