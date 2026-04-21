<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chatbot;
use App\Models\ChatbotConversation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    public function export(Chatbot $chatbot): StreamedResponse
    {
        $this->authorize('view', $chatbot);

        $filename = 'conversations-' . $chatbot->id . '-' . now()->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($chatbot) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['session_id', 'status', 'message_count', 'visitor_ip', 'created_at', 'role', 'content', 'message_at']);

            $chatbot->conversations()->with('messages')->orderByDesc('created_at')->chunk(100, function ($conversations) use ($handle) {
                foreach ($conversations as $conv) {
                    foreach ($conv->messages as $msg) {
                        fputcsv($handle, [
                            $conv->session_id,
                            $conv->status,
                            $conv->message_count,
                            $conv->visitor_ip,
                            $conv->created_at,
                            $msg->role,
                            $msg->content,
                            $msg->created_at,
                        ]);
                    }
                }
            });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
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
