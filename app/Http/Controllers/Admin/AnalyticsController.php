<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chatbot;
use App\Models\ChatbotAnalytic;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(Chatbot $chatbot): View
    {
        $this->authorize('view', $chatbot);
        $rows = ChatbotAnalytic::where('chatbot_id', $chatbot->id)
            ->where('date', '>=', now()->subDays(29)->toDateString())
            ->orderBy('date')
            ->get();

        $conversationChart = collect(range(29, 0))->map(function ($daysAgo) use ($rows) {
            $date = now()->subDays($daysAgo)->toDateString();
            $row  = $rows->firstWhere('date', $date);

            return [
                'label' => now()->subDays($daysAgo)->format('d M'),
                'conversations' => $row?->total_conversations ?? 0,
                'messages'      => $row?->total_messages ?? 0,
            ];
        })->values()->all();

        $totals = [
            'conversations'  => $rows->sum('total_conversations'),
            'messages'       => $rows->sum('total_messages'),
            'unique_visitors'=> $rows->sum('unique_visitors'),
            'bot_handled'    => $rows->sum('bot_handled'),
            'agent_handled'  => $rows->sum('agent_handled'),
        ];

        return view('admin.analytics.index', compact('chatbot', 'conversationChart', 'totals', 'rows'));
    }
}
