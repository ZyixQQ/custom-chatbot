<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chatbot;
use App\Models\ChatbotAnalytic;
use App\Models\ChatbotConversation;
use App\Models\ChatbotMessage;
use App\Services\ChannelSender;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InboxController extends Controller
{
    public function __construct(private ChannelSender $sender) {}
    public function index(Chatbot $chatbot): View
    {
        $this->authorize('view', $chatbot);

        $filter = request('filter', 'active');
        $query  = $chatbot->conversations()->withCount('messages');

        match ($filter) {
            'waiting' => $query->where('status', 'open'),
            'mine'    => $query->whereIn('status', ['open', 'agent'])->where('handled_by', auth()->user()->name),
            'bot'     => $query->where('status', 'bot'),
            'closed'  => $query->where('status', 'closed'),
            default   => $query->whereIn('status', ['open', 'agent', 'bot']),
        };

        $conversations = $query
            ->orderByDesc('unread_agent')
            ->orderByDesc('last_message_at')
            ->paginate(30);

        return view('admin.inbox.index', compact('chatbot', 'conversations', 'filter'));
    }

    public function inboxCount(Chatbot $chatbot): JsonResponse
    {
        $this->authorize('view', $chatbot);
        $count = $chatbot->conversations()
            ->whereIn('status', ['open', 'agent'])
            ->where('unread_agent', '>', 0)
            ->count();

        return response()->json(['count' => $count]);
    }

    public function show(Chatbot $chatbot, ChatbotConversation $conversation): View
    {
        $this->authorize('view', $chatbot);
        $messages = $conversation->messages()->orderBy('id')->get();

        $conversation->update(['unread_agent' => 0]);

        return view('admin.inbox.show', compact('chatbot', 'conversation', 'messages'));
    }

    public function reply(Request $request, Chatbot $chatbot, ChatbotConversation $conversation): JsonResponse
    {
        $this->authorize('view', $chatbot);
        $request->validate(['message' => 'required|string|max:2000']);

        if ($conversation->isClosed()) {
            return response()->json(['error' => 'Conversation is closed'], 422);
        }

        $message = ChatbotMessage::create([
            'conversation_id' => $conversation->id,
            'chatbot_id'      => $chatbot->id,
            'role'            => 'agent',
            'content'         => $request->message,
        ]);

        $conversation->update([
            'status'          => 'agent',
            'unread_agent'    => 0,
            'last_message_at' => now(),
            'handled_by'      => auth()->user()->name,
        ]);

        $analytic = ChatbotAnalytic::firstOrCreate(
            ['chatbot_id' => $chatbot->id, 'date' => today()]
        );
        $analytic->increment('agent_handled');

        // WhatsApp / Telegram konuşmasıysa cevabı o kanala da ilet
        $this->sender->send($conversation, $chatbot, $request->message);

        return response()->json([
            'success' => true,
            'message' => [
                'id'         => $message->id,
                'role'       => $message->role,
                'content'    => $message->content,
                'created_at' => $message->created_at,
            ],
        ]);
    }

    public function messages(Request $request, Chatbot $chatbot, ChatbotConversation $conversation): JsonResponse
    {
        $this->authorize('view', $chatbot);
        $after    = (int) ($request->after ?? 0);
        $messages = $conversation->messages()
            ->where('id', '>', $after)
            ->orderBy('id')
            ->get()
            ->map(fn ($m) => [
                'id'         => $m->id,
                'role'       => $m->role,
                'content'    => $m->content,
                'created_at' => $m->created_at,
            ]);

        return response()->json(['messages' => $messages]);
    }

    public function takeOver(Request $request, Chatbot $chatbot, ChatbotConversation $conversation): JsonResponse
    {
        $this->authorize('view', $chatbot);
        $conversation->update([
            'status'     => 'agent',
            'handled_by' => auth()->user()->name,
        ]);

        return response()->json(['success' => true, 'status' => 'agent']);
    }

    public function handBack(Request $request, Chatbot $chatbot, ChatbotConversation $conversation): JsonResponse
    {
        $this->authorize('view', $chatbot);
        $conversation->update([
            'status'     => 'bot',
            'handled_by' => null,
        ]);

        return response()->json(['success' => true, 'status' => 'bot']);
    }

    public function close(Request $request, Chatbot $chatbot, ChatbotConversation $conversation): JsonResponse
    {
        $this->authorize('view', $chatbot);
        $conversation->update(['status' => 'closed']);

        return response()->json(['success' => true, 'status' => 'closed']);
    }
}
