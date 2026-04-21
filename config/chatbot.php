<?php

return [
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
