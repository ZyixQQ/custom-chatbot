<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatbotAnalytic extends Model
{
    protected $fillable = [
        'chatbot_id',
        'date',
        'total_conversations',
        'total_messages',
        'unique_visitors',
        'avg_response_time_ms',
        'bot_handled',
        'agent_handled',
    ];

    protected $casts = [
        'date'                 => 'date',
        'total_conversations'  => 'integer',
        'total_messages'       => 'integer',
        'unique_visitors'      => 'integer',
        'avg_response_time_ms' => 'integer',
        'bot_handled'          => 'integer',
        'agent_handled'        => 'integer',
    ];

    public function chatbot(): BelongsTo
    {
        return $this->belongsTo(Chatbot::class);
    }
}
