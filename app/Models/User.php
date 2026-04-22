<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_available',
        'notify_new_conversation',
        'notify_new_message',
        'is_admin',
        'plan',
        'is_suspended',
        'max_bots',
        'allowed_channels',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at'        => 'datetime',
            'password'                 => 'hashed',
            'is_available'             => 'boolean',
            'notify_new_conversation'  => 'boolean',
            'notify_new_message'       => 'boolean',
            'is_admin'                 => 'boolean',
            'is_suspended'             => 'boolean',
            'allowed_channels'         => 'array',
        ];
    }

    public function chatbots(): HasMany
    {
        return $this->hasMany(Chatbot::class);
    }
}
