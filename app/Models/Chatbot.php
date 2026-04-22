<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Chatbot extends Model
{
    use HasFactory, HasUlids, SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'api_key',
        'mode',
        'system_prompt',
        'welcome_message',
        'handoff_trigger_phrases',
        'offline_message',
        'widget_color',
        'widget_position',
        'widget_title',
        'allowed_domains',
        'is_active',
        'owner_email',
        'avatar_url',
        'show_powered_by',
        'language',
        'wa_phone_number_id',
        'wa_access_token',
        'wa_verify_token',
        'tg_bot_token',
    ];

    protected $casts = [
        'allowed_domains'         => 'array',
        'handoff_trigger_phrases' => 'array',
        'is_active'               => 'boolean',
        'show_powered_by'         => 'boolean',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (self $model) {
            if (empty($model->api_key)) {
                $model->api_key = (string) Str::uuid();
            }
        });
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function sources(): HasMany
    {
        return $this->hasMany(ChatbotSource::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(ChatbotConversation::class);
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(ChatbotChunk::class);
    }

    public function analytics(): HasMany
    {
        return $this->hasMany(ChatbotAnalytic::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatbotMessage::class);
    }

    public function isAiEnabled(): bool
    {
        return $this->mode !== 'live';
    }

    public function isLiveEnabled(): bool
    {
        return $this->mode !== 'ai';
    }
}
