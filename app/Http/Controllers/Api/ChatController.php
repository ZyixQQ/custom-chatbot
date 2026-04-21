<?php

namespace App\Http\Controllers\Api;

use App\AI\Contracts\ChatProviderContract;
use App\Http\Controllers\Controller;
use App\Models\Chatbot;
use App\Models\ChatbotAnalytic;
use App\Models\ChatbotConversation;
use App\Models\ChatbotMessage;
use App\Notifications\NewConversationNotification;
use App\Notifications\NewMessageNotification;
use App\Services\RagService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    public function __construct(private RagService $rag) {}

    public function init(Request $request, string $api_key): JsonResponse
    {
        $chatbot = $this->resolveChatbot($request, $api_key);
        if ($chatbot instanceof JsonResponse) return $chatbot;

        $status = match ($chatbot->mode) {
            'live'  => 'open',
            default => 'bot',
        };

        $conversation = ChatbotConversation::create([
            'chatbot_id' => $chatbot->id,
            'session_id' => (string) Str::uuid(),
            'status'     => $status,
            'visitor_ip' => $request->ip(),
            'visitor_ua' => $request->userAgent(),
        ]);

        $this->logRequest($request, $chatbot, 'init', $conversation->session_id);

        // Live / Hybrid modda botun sahibine yeni konuşma bildirimi gönder
        if ($chatbot->isLiveEnabled() && $chatbot->user) {
            $chatbot->user->notify(new NewConversationNotification($conversation, $chatbot));
        }

        return response()->json([
            'session_id'       => $conversation->session_id,
            'welcome_message'  => $chatbot->welcome_message,
            'widget_color'     => $chatbot->widget_color,
            'widget_title'     => $chatbot->widget_title,
            'widget_position'  => $chatbot->widget_position,
            'mode'             => $chatbot->mode,
            'waiting_message'  => 'Bir temsilci yakında yanıt verecek...',
            'avatar_url'       => $chatbot->avatar_url,
            'show_powered_by'  => $chatbot->show_powered_by,
        ]);
    }

    public function message(Request $request, string $api_key): JsonResponse
    {
        $request->validate([
            'session_id' => 'required|string',
            'message'    => 'required|string|max:1000',
        ]);

        $chatbot = $this->resolveChatbot($request, $api_key);
        if ($chatbot instanceof JsonResponse) return $chatbot;

        $conversation = ChatbotConversation::where('session_id', $request->session_id)->first();
        if (! $conversation) {
            return response()->json(['error' => 'Conversation not found'], 404);
        }

        if ($conversation->isClosed()) {
            return response()->json(['error' => 'Conversation is closed'], 422);
        }

        $userMessage = strip_tags(preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', '', $request->message));

        $this->logRequest($request, $chatbot, 'message', $request->session_id, strlen($userMessage));

        ChatbotMessage::create([
            'conversation_id' => $conversation->id,
            'chatbot_id'      => $chatbot->id,
            'role'            => 'user',
            'content'         => $userMessage,
        ]);

        $conversation->increment('message_count');
        $conversation->increment('unread_agent');
        $conversation->update(['last_message_at' => now()]);

        // notify_new_message tercihi açıksa botun sahibine bildirim gönder
        if ($chatbot->isLiveEnabled() && $chatbot->user && $chatbot->user->notify_new_message) {
            $savedMsg = ChatbotMessage::where('conversation_id', $conversation->id)
                ->where('role', 'user')->latest()->first();
            if ($savedMsg) {
                $chatbot->user->notify(new NewMessageNotification($savedMsg, $conversation, $chatbot));
            }
        }

        return match ($chatbot->mode) {
            'live'   => $this->handleLiveMode($conversation),
            'hybrid' => $this->handleHybridMode($request, $chatbot, $conversation, $userMessage),
            default  => $this->handleAiMode($chatbot, $conversation, $userMessage),
        };
    }

    public function poll(Request $request, string $api_key): JsonResponse
    {
        $request->validate([
            'session_id' => 'required|string',
            'after'      => 'nullable|integer',
        ]);

        $chatbot = $this->resolveChatbot($request, $api_key);
        if ($chatbot instanceof JsonResponse) return $chatbot;

        $conversation = ChatbotConversation::where('session_id', $request->session_id)->first();
        if (! $conversation) {
            return response()->json(['error' => 'Conversation not found'], 404);
        }

        if ($conversation->isClosed()) {
            return response()->json(['closed' => true]);
        }

        $after    = (int) ($request->after ?? 0);
        $messages = ChatbotMessage::where('conversation_id', $conversation->id)
            ->where('id', '>', $after)
            ->whereIn('role', ['bot', 'agent'])
            ->orderBy('id')
            ->get()
            ->map(fn ($m) => [
                'id'         => $m->id,
                'role'       => $m->role,
                'content'    => $m->content,
                'created_at' => $m->created_at,
            ]);

        return response()->json([
            'messages' => $messages,
            'status'   => $conversation->status,
            'closed'   => false,
        ]);
    }

    public function requestHandoff(Request $request, string $api_key): JsonResponse
    {
        $request->validate(['session_id' => 'required|string']);

        $chatbot = $this->resolveChatbot($request, $api_key);
        if ($chatbot instanceof JsonResponse) return $chatbot;

        $conversation = ChatbotConversation::where('session_id', $request->session_id)->first();
        if (! $conversation) {
            return response()->json(['error' => 'Conversation not found'], 404);
        }

        if ($conversation->isHandledByAgent()) {
            return response()->json(['already_assigned' => true]);
        }

        $conversation->update([
            'status'       => 'open',
            'unread_agent' => $conversation->unread_agent + 1,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Temsilci bağlanıyor, lütfen bekleyin.',
        ]);
    }

    // ─── Mod handlers ────────────────────────────────────────────────────────

    private function handleLiveMode(ChatbotConversation $conversation): JsonResponse
    {
        return response()->json([
            'reply'      => null,
            'waiting'    => true,
            'session_id' => $conversation->session_id,
        ]);
    }

    private function handleAiMode(Chatbot $chatbot, ChatbotConversation $conversation, string $userMessage): JsonResponse
    {
        return response()->json([
            'reply'      => $this->aiReply($chatbot, $conversation, $userMessage),
            'waiting'    => false,
            'session_id' => $conversation->session_id,
        ]);
    }

    private function handleHybridMode(Request $request, Chatbot $chatbot, ChatbotConversation $conversation, string $userMessage): JsonResponse
    {
        if ($conversation->isHandledByAgent()) {
            return response()->json(['reply' => null, 'waiting' => true, 'session_id' => $conversation->session_id]);
        }

        $reply = $this->aiReply($chatbot, $conversation, $userMessage);

        if ($conversation->status === 'open') {
            return response()->json(['reply' => $reply, 'waiting' => false, 'session_id' => $conversation->session_id]);
        }

        $phrases   = $chatbot->handoff_trigger_phrases ?? [];
        $triggered = ! empty($phrases) && collect($phrases)->contains(
            fn ($phrase) => str_contains(mb_strtolower($userMessage), mb_strtolower($phrase))
        );

        if ($triggered) {
            $conversation->update(['status' => 'open']);
            return response()->json([
                'reply'             => $reply,
                'handoff_triggered' => true,
                'waiting'           => true,
                'session_id'        => $conversation->session_id,
            ]);
        }

        return response()->json(['reply' => $reply, 'waiting' => false, 'session_id' => $conversation->session_id]);
    }

    // ─── AI reply ────────────────────────────────────────────────────────────

    private function aiReply(Chatbot $chatbot, ChatbotConversation $conversation, string $userMessage): string
    {
        $chunks  = $this->rag->findRelevantChunks($chatbot, $userMessage, config('chatbot.max_context_chunks'));
        $context = implode("\n\n---\n\n", $chunks);

        $systemPrompt = $chatbot->system_prompt ?? '';
        if (! empty($context)) {
            $systemPrompt .= "\n\nKnowledge Base:\n" . $context;
        }

        $history = $conversation->messages()
            ->whereIn('role', ['user', 'bot'])
            ->orderBy('id')
            ->take(20)
            ->get()
            ->map(fn ($m) => [
                'role'    => $m->role === 'bot' ? 'assistant' : 'user',
                'content' => $m->content,
            ])
            ->all();

        $reply = app(ChatProviderContract::class)->complete($systemPrompt, $history, config('chatbot.max_tokens'));

        ChatbotMessage::create([
            'conversation_id' => $conversation->id,
            'chatbot_id'      => $chatbot->id,
            'role'            => 'bot',
            'content'         => $reply,
        ]);

        $conversation->update(['last_message_at' => now()]);

        ChatbotAnalytic::updateOrCreate(
            ['chatbot_id' => $chatbot->id, 'date' => today()],
            ['bot_handled' => \DB::raw('bot_handled + 1')]
        );

        return $reply;
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    private function resolveChatbot(Request $request, string $api_key): Chatbot|JsonResponse
    {
        $chatbot = $request->attributes->get('chatbot');

        if (! $chatbot) {
            $chatbot = Chatbot::where('api_key', $api_key)->where('is_active', true)->first();
        }

        if (! $chatbot) {
            return response()->json(['error' => 'Not found'], 404);
        }

        return $chatbot;
    }

    private function logRequest(Request $request, Chatbot $chatbot, string $action, string $sessionId, int $messageLength = 0): void
    {
        if (! config('chatbot.log_chat_requests', true)) {
            return;
        }

        Log::channel('chat')->info('Chat request', [
            'action'         => $action,
            'api_key'        => substr($chatbot->api_key, 0, 8) . '…',
            'chatbot'        => $chatbot->name,
            'session_id'     => substr($sessionId, 0, 8) . '…',
            'ip'             => $request->ip(),
            'message_length' => $messageLength,
        ]);
    }
}
