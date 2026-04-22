<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chatbot;
use App\Models\ChatbotAnalytic;
use App\Services\PlanService;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $userId = auth()->id();

        $totalChatbots  = Chatbot::where('user_id', $userId)->count();
        $activeChatbots = Chatbot::where('user_id', $userId)->where('is_active', true)->count();

        $chatbotIds = Chatbot::where('user_id', $userId)->pluck('id');

        $monthlyConversations = ChatbotAnalytic::whereIn('chatbot_id', $chatbotIds)
            ->where('date', '>=', now()->startOfMonth())
            ->sum('total_conversations');

        $monthlyMessages = ChatbotAnalytic::whereIn('chatbot_id', $chatbotIds)
            ->where('date', '>=', now()->startOfMonth())
            ->sum('total_messages');

        $chartData = collect(range(6, 0))->map(function ($daysAgo) use ($chatbotIds) {
            $date  = now()->subDays($daysAgo)->toDateString();
            $count = ChatbotAnalytic::whereIn('chatbot_id', $chatbotIds)->where('date', $date)->sum('total_conversations');

            return [
                'label' => now()->subDays($daysAgo)->format('d M'),
                'value' => (int) $count,
            ];
        })->values()->all();

        $user      = auth()->user();
        $planLimits = ['bots' => $user->max_bots ?? 1];

        return view('admin.dashboard', compact(
            'totalChatbots',
            'activeChatbots',
            'monthlyConversations',
            'monthlyMessages',
            'chartData',
            'planLimits'
        ));
    }
}
