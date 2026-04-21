<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatbotConversation extends Model
{
    use HasFactory;
    protected $fillable = [
        'chatbot_id',
        'session_id',
        'status',
        'visitor_ip',
        'visitor_ua',
        'visitor_name',
        'handled_by',
        'unread_agent',
        'message_count',
        'last_message_at',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
        'unread_agent'    => 'integer',
        'message_count'   => 'integer',
    ];

    public function chatbot(): BelongsTo
    {
        return $this->belongsTo(Chatbot::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatbotMessage::class, 'conversation_id');
    }

    public function isHandledByAgent(): bool
    {
        return $this->status === 'agent';
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }
}
