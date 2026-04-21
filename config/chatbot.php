<?php

return [
    'plans' => [
        'free'       => ['bots' => 1,  'sources' => 3,  'messages_per_month' => 100],
        'starter'    => ['bots' => 3,  'sources' => 10, 'messages_per_month' => 1000],
        'pro'        => ['bots' => 10, 'sources' => 50, 'messages_per_month' => 10000],
        'enterprise' => ['bots' => -1, 'sources' => -1, 'messages_per_month' => -1],
    ],

    'chunk_size'         => env('CHATBOT_CHUNK_SIZE', 500),
    'chunk_overlap'      => env('CHATBOT_CHUNK_OVERLAP', 50),
    'max_context_chunks' => env('CHATBOT_MAX_CONTEXT_CHUNKS', 5),
    'max_tokens'         => env('CHATBOT_MAX_TOKENS', 500),
    'temperature'        => env('CHATBOT_TEMPERATURE', 0.7),
    'widget_version'          => '1.0.0',
    'rate_limit_per_minute'   => env('CHATBOT_RATE_LIMIT_PER_MINUTE', 30),
    'max_message_length'      => env('CHATBOT_MAX_MESSAGE_LENGTH', 1000),
    'log_chat_requests'       => env('LOG_CHAT_REQUESTS', true),
];
