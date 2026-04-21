<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatbotConversation;
use Illuminate\View\View;

class GlobalInboxController extends Controller
{
    public function index(): View
    {
        $chatbotIds = auth()->user()->chatbots()->pluck('id');
        $filter     = request('filter', 'active');

        $query = ChatbotConversation::whereIn('chatbot_id', $chatbotIds)
            ->with('chatbot');

        match ($filter) {
            'waiting' => $query->where('status', 'open'),
            'bot'     => $query->where('status', 'bot'),
            'mine'    => $query->whereIn('status', ['open', 'agent'])->where('handled_by', auth()->user()->name),
            'closed'  => $query->where('status', 'closed'),
            default   => $query->whereIn('status', ['open', 'agent', 'bot']),
        };

        $conversations = $query
            ->orderByDesc('unread_agent')
            ->orderByDesc('last_message_at')
            ->paginate(30);

        $counts = [
            'active'  => ChatbotConversation::whereIn('chatbot_id', $chatbotIds)->whereIn('status', ['open', 'agent', 'bot'])->count(),
            'waiting' => ChatbotConversation::whereIn('chatbot_id', $chatbotIds)->where('status', 'open')->count(),
            'bot'     => ChatbotConversation::whereIn('chatbot_id', $chatbotIds)->where('status', 'bot')->count(),
            'mine'    => ChatbotConversation::whereIn('chatbot_id', $chatbotIds)->whereIn('status', ['open', 'agent'])->where('handled_by', auth()->user()->name)->count(),
        ];

        return view('admin.global-inbox.index', compact('conversations', 'filter', 'counts'));
    }
}
