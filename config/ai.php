<?php

return [
    'chat_provider'      => env('AI_CHAT_PROVIDER', 'claude'),
    'embedding_provider' => env('AI_EMBEDDING_PROVIDER', 'none'),

    'anthropic_api_key'  => env('ANTHROPIC_API_KEY'),
    'anthropic_model'    => env('ANTHROPIC_MODEL', 'claude-3-5-haiku-20241022'),

    'openai_api_key'          => env('OPENAI_API_KEY'),
    'openai_model'            => env('OPENAI_MODEL', 'gpt-4o-mini'),
    'openai_embedding_model'  => env('OPENAI_EMBEDDING_MODEL', 'text-embedding-3-small'),

    'voyage_api_key'          => env('VOYAGE_API_KEY'),
    'voyage_embedding_model'  => env('VOYAGE_EMBEDDING_MODEL', 'voyage-large-2-instruct'),
];
