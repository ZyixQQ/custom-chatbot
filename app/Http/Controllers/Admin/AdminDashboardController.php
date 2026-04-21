<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chatbot;
use App\Models\ChatbotAnalytic;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $totalChatbots  = Chatbot::count();
        $activeChatbots = Chatbot::where('is_active', true)->count();

        $monthlyConversations = ChatbotAnalytic::where('date', '>=', now()->startOfMonth())
            ->sum('total_conversations');

        $monthlyMessages = ChatbotAnalytic::where('date', '>=', now()->startOfMonth())
            ->sum('total_messages');

        $chartData = collect(range(6, 0))->map(function ($daysAgo) {
            $date  = now()->subDays($daysAgo)->toDateString();
            $count = ChatbotAnalytic::where('date', $date)->sum('total_conversations');

            return [
                'label' => now()->subDays($daysAgo)->format('d M'),
                'value' => (int) $count,
            ];
        })->values()->all();

        return view('admin.dashboard', compact(
            'totalChatbots',
            'activeChatbots',
            'monthlyConversations',
            'monthlyMessages',
            'chartData'
        ));
    }
}
