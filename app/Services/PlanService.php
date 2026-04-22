<?php

namespace App\Services;

use App\Models\User;

class PlanService
{
    public static function canCreateBot(User $user): bool
    {
        $max = (int) ($user->max_bots ?? 1);
        if ($max === 0) return false;
        return $user->chatbots()->count() < $max;
    }

    public static function canAddSource(User $user, $chatbot): bool
    {
        // Kaynak limiti şimdilik sınırsız — ileriye dönük buraya eklenebilir
        return true;
    }

    public static function canUseChannel(User $user, string $channel): bool
    {
        if ($channel === 'widget') return true; // widget her zaman açık
        $allowed = $user->allowed_channels ?? ['widget'];
        return in_array($channel, $allowed);
    }

    public static function allowedChannels(User $user): array
    {
        return $user->allowed_channels ?? ['widget'];
    }
}
