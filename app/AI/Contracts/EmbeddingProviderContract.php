<?php

namespace App\AI\Contracts;

interface EmbeddingProviderContract
{
    /**
     * @param  string  $text
     * @return float[]
     */
    public function embed(string $text): array;
}
