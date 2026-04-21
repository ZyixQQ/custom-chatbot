<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatbotSource extends Model
{
    use HasFactory;
    protected $fillable = [
        'chatbot_id',
        'type',
        'title',
        'content',
        'source_url',
        'file_path',
        'status',
        'chunk_count',
        'error_message',
        'last_synced_at',
        'refresh_hours',
    ];

    protected $casts = [
        'last_synced_at' => 'datetime',
        'chunk_count'    => 'integer',
    ];

    public function chatbot(): BelongsTo
    {
        return $this->belongsTo(Chatbot::class);
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(ChatbotChunk::class, 'source_id');
    }
}
