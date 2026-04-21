@extends('layouts.admin')

@section('title', 'Konuşma — ' . substr($conversation->session_id, 0, 8))

@section('content')

<div class="flex items-center justify-between mb-6">
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.chatbots.inbox.index', $chatbot) }}" class="text-gray-400 hover:text-gray-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <h2 class="text-xl font-semibold text-gray-800">
            Konuşma
            <span class="text-gray-400 font-mono text-sm ml-1">{{ substr($conversation->session_id, 0, 12) }}…</span>
        </h2>
    </div>

    <div class="flex gap-3" id="action-btns">
        @if($conversation->status !== 'agent')
        <button onclick="takeOver()"
                class="text-sm font-medium text-indigo-600 hover:text-indigo-800 border border-indigo-200 px-4 py-2 rounded-lg transition">
            Devral
        </button>
        @endif
        @if(!$conversation->isClosed())
        <button onclick="closeConv()"
                class="text-sm font-medium text-gray-600 hover:text-gray-800 border border-gray-300 px-4 py-2 rounded-lg transition">
            Kapat
        </button>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-4 gap-6">

    {{-- Chat --}}
    <div class="xl:col-span-3 bg-white rounded-xl shadow-sm flex flex-col" style="height: 600px;">
        <div id="msg-thread" class="flex-1 overflow-y-auto p-6 space-y-3">
            @foreach($messages as $msg)
                @include('admin.inbox._bubble', ['msg' => $msg])
            @endforeach
        </div>

        @unless($conversation->isClosed())
        <div class="border-t border-gray-100 p-4 space-y-2">
            {{-- Quick replies --}}
            <div class="flex gap-2 flex-wrap">
                @foreach(['Teşekkürler', 'Bir dakika', 'Anladım, yardımcı oluyorum', 'Başka bir sorunuz var mı?'] as $qr)
                <button type="button" onclick="quickReply('{{ $qr }}')"
                        class="text-xs bg-gray-100 hover:bg-gray-200 text-gray-600 px-2.5 py-1 rounded-full transition">
                    {{ $qr }}
                </button>
                @endforeach
            </div>
            <form id="reply-form" class="flex gap-3">
                @csrf
                <textarea id="reply-input" rows="2"
                          placeholder="Yanıtınızı yazın..."
                          class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400 resize-none"></textarea>
                <button type="submit"
                        class="self-end bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-5 py-2 rounded-lg transition">
                    Gönder
                </button>
            </form>
        </div>
        @else
        <div class="border-t border-gray-100 p-4 text-center text-sm text-gray-400">
            Bu konuşma kapatılmış.
        </div>
        @endunless
    </div>

    {{-- Meta --}}
    <div class="space-y-4">
        <div class="bg-white rounded-xl shadow-sm p-5">
            <h3 class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-3">Durum</h3>
            <p id="conv-status"
               class="text-sm font-medium capitalize {{ $conversation->status === 'agent' ? 'text-green-600' : 'text-yellow-600' }}">
                {{ ['open'=>'Bekliyor','bot'=>'Bot','agent'=>'Temsilci','closed'=>'Kapalı'][$conversation->status] ?? $conversation->status }}
            </p>
            @if($conversation->handled_by)
            <p class="text-xs text-gray-400 mt-1">{{ $conversation->handled_by }}</p>
            @endif
        </div>

        <div class="bg-white rounded-xl shadow-sm p-5">
            <h3 class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-3">Ziyaretçi</h3>
            <dl class="space-y-2 text-sm">
                <div>
                    <dt class="text-xs text-gray-400">IP</dt>
                    <dd class="font-mono text-xs text-gray-600">{{ $conversation->visitor_ip ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-400">Başlangıç</dt>
                    <dd class="text-xs text-gray-600">{{ $conversation->created_at->format('d.m.Y H:i') }}</dd>
                </div>
            </dl>
        </div>
    </div>

</div>

<script>
var CHATBOT_ID  = '{{ $chatbot->id }}';
var CONV_ID     = '{{ $conversation->id }}';
var lastId      = {{ $messages->last()?->id ?? 0 }};
var isClosed    = {{ $conversation->isClosed() ? 'true' : 'false' }};
var replyUrl    = '{{ route('admin.chatbots.inbox.reply', [$chatbot, $conversation]) }}';
var messagesUrl = '{{ route('admin.chatbots.inbox.messages', [$chatbot, $conversation]) }}';
var takeOverUrl = '{{ route('admin.chatbots.inbox.takeover', [$chatbot, $conversation]) }}';
var closeUrl    = '{{ route('admin.chatbots.inbox.close', [$chatbot, $conversation]) }}';
var csrfToken   = document.querySelector('meta[name="csrf-token"]').content;

function appendBubble(msg) {
    var thread = document.getElementById('msg-thread');
    var wrap   = document.createElement('div');
    wrap.className = msg.role === 'user' ? 'flex justify-end' : 'flex justify-start';

    var bubble = document.createElement('div');
    var cls = {
        user:  'max-w-lg bg-indigo-600 text-white rounded-2xl rounded-br-sm px-4 py-2.5 text-sm',
        bot:   'max-w-lg bg-gray-100 text-gray-800 rounded-2xl rounded-bl-sm px-4 py-2.5 text-sm',
        agent: 'max-w-lg bg-blue-100 text-blue-900 rounded-2xl rounded-bl-sm px-4 py-2.5 text-sm',
    };
    bubble.className = cls[msg.role] || cls.bot;

    var prefix = msg.role === 'agent' ? '<strong>Temsilci:</strong> ' : (msg.role === 'bot' ? '' : '');
    bubble.innerHTML = prefix + escHtml(msg.content);
    wrap.appendChild(bubble);
    thread.appendChild(wrap);
    thread.scrollTop = thread.scrollHeight;
    lastId = msg.id;
}

function escHtml(s) {
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

function quickReply(text) {
    document.getElementById('reply-input').value = text;
    document.getElementById('reply-input').focus();
}

document.getElementById('reply-form')?.addEventListener('submit', function (e) {
    e.preventDefault();
    var input = document.getElementById('reply-input');
    var msg   = input.value.trim();
    if (! msg) return;
    input.value    = '';
    input.disabled = true;

    fetch(replyUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
        body: JSON.stringify({ message: msg }),
    })
    .then(function (r) { return r.json(); })
    .then(function (data) {
        if (data.success) appendBubble(data.message);
        input.disabled = false;
        input.focus();
    })
    .catch(function () { input.disabled = false; });
});

function takeOver() {
    fetch(takeOverUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
        body: '{}',
    })
    .then(function (r) { return r.json(); })
    .then(function () {
        document.getElementById('conv-status').textContent = 'Temsilci';
        document.getElementById('conv-status').className   = 'text-sm font-medium capitalize text-green-600';
        var btn = document.querySelector('[onclick="takeOver()"]');
        if (btn) btn.remove();
    });
}

function closeConv() {
    if (! confirm('Konuşmayı kapatmak istediğinize emin misiniz?')) return;
    fetch(closeUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
        body: '{}',
    })
    .then(function () { window.location.reload(); });
}

if (! isClosed) {
    setInterval(function () {
        fetch(messagesUrl + '?after=' + lastId)
            .then(function (r) { return r.json(); })
            .then(function (data) {
                data.messages.forEach(appendBubble);
            })
            .catch(function () {});
    }, 3000);
}

// Scroll to bottom on load
(function () {
    var t = document.getElementById('msg-thread');
    if (t) t.scrollTop = t.scrollHeight;
})();
</script>

@endsection
