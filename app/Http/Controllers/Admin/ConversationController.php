<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chatbot;
use App\Models\ChatbotConversation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConversationController extends Controller
{
    public function index(Request $request, Chatbot $chatbot): View
    {
        $this->authorize('view', $chatbot);
        $query = $chatbot->conversations()->withCount('messages');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $query->where('session_id', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->from);
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->to);
        }

        $conversations = $query->orderByDesc('last_message_at')->paginate(15)->withQueryString();

        return view('admin.conversations.index', compact('chatbot', 'conversations'));
    }

    public function show(Chatbot $chatbot, ChatbotConversation $conversation): View
    {
        $this->authorize('view', $chatbot);
        $messages = $conversation->messages()->orderBy('id')->get();

        return view('admin.conversations.show', compact('chatbot', 'conversation', 'messages'));
    }

    public function destroy(Chatbot $chatbot, ChatbotConversation $conversation): RedirectResponse
    {
        $this->authorize('delete', $chatbot);
        $conversation->delete();

        return redirect()
            ->route('admin.chatbots.conversations.index', $chatbot)
            ->with('success', 'Konuşma silindi.');
    }
}
