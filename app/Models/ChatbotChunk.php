<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatbotChunk extends Model
{
    use HasFactory;
    protected $fillable = [
        'chatbot_id',
        'source_id',
        'chunk_index',
        'content',
        'embedding',
        'token_count',
    ];

    protected $casts = [
        'embedding'   => 'array',
        'chunk_index' => 'integer',
        'token_count' => 'integer',
    ];

    public function source(): BelongsTo
    {
        return $this->belongsTo(ChatbotSource::class, 'source_id');
    }

    public function chatbot(): BelongsTo
    {
        return $this->belongsTo(Chatbot::class);
    }
}
