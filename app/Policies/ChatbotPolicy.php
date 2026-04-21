<?php

namespace App\Policies;

use App\Models\Chatbot;
use App\Models\User;
class ChatbotPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Chatbot $chatbot): bool
    {
        return $chatbot->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Chatbot $chatbot): bool
    {
        return $chatbot->user_id === $user->id;
    }

    public function delete(User $user, Chatbot $chatbot): bool
    {
        return $chatbot->user_id === $user->id;
    }
}
