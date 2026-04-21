<?php

namespace App\AI\Contracts;

interface ChatProviderContract
{
    /**
     * @param  string  $systemPrompt
     * @param  array   $messages  [['role'=>'user'|'assistant', 'content'=>'...'], ...]
     * @param  int     $maxTokens
     * @return string
     */
    public function complete(string $systemPrompt, array $messages, int $maxTokens): string;
}
