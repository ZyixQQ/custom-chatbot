<?php

namespace App\Services;

use App\Models\User;

class PlanService
{
    public static function limits(User $user): array
    {
        return config('chatbot.plans.' . $user->plan, config('chatbot.plans.free'));
    }

    public static function canCreateBot(User $user): bool
    {
        $limit = static::limits($user)['bots'];
        if ($limit === -1) return true;
        return $user->chatbots()->count() < $limit;
    }

    public static function canAddSource(User $user, $chatbot): bool
    {
        $limit = static::limits($user)['sources'];
        if ($limit === -1) return true;
        return $chatbot->sources()->count() < $limit;
    }
}
