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
        <button id="btn-takeover" onclick="takeOver()"
                class="text-sm font-medium text-indigo-600 hover:text-indigo-800 border border-indigo-200 px-4 py-2 rounded-lg transition">
            Devral
        </button>
        @endif
        @if($conversation->status === 'agent')
        <button id="btn-handback" onclick="handBackToBot()"
                class="text-sm font-medium text-violet-600 hover:text-violet-800 border border-violet-200 px-4 py-2 rounded-lg transition">
            Yapay Zekaya Devret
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
                    <dt class="text-xs text-gray-400">Kanal</dt>
                    <dd class="text-xs font-medium mt-0.5">
                        @php $ua = $conversation->visitor_ua ?? ''; @endphp
                        @if($ua === 'wa')
                            <span class="inline-flex items-center gap-1 text-green-700 bg-green-50 px-2 py-0.5 rounded-full">
                                <svg class="w-3 h-3 fill-current" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
                                WhatsApp
                            </span>
                        @elseif($ua === 'tg')
                            <span class="inline-flex items-center gap-1 text-blue-700 bg-blue-50 px-2 py-0.5 rounded-full">
                                <svg class="w-3 h-3 fill-current" viewBox="0 0 24 24"><path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg>
                                Telegram
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 text-gray-600 bg-gray-100 px-2 py-0.5 rounded-full">Web Widget</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-400">IP / ID</dt>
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
var takeOverUrl  = '{{ route('admin.chatbots.inbox.takeover', [$chatbot, $conversation]) }}';
var handBackUrl  = '{{ route('admin.chatbots.inbox.handback', [$chatbot, $conversation]) }}';
var closeUrl     = '{{ route('admin.chatbots.inbox.close', [$chatbot, $conversation]) }}';
var csrfToken   = document.querySelector('meta[name="csrf-token"]').content;

function appendBubble(msg) {
    var thread = document.getElementById('msg-thread');

    var wrapCls = {
        user:  'flex justify-start',
        bot:   'flex justify-end',
        agent: 'flex justify-end',
    };
    var bubbleCls = {
        user:  'max-w-[70%] bg-gray-100 text-gray-800 rounded-2xl rounded-tl-sm px-4 py-2.5 text-sm shadow-sm',
        bot:   'max-w-[70%] bg-violet-100 text-violet-900 rounded-2xl rounded-tr-sm px-4 py-2.5 text-sm shadow-sm',
        agent: 'max-w-[70%] bg-indigo-600 text-white rounded-2xl rounded-tr-sm px-4 py-2.5 text-sm shadow-sm',
    };
    var labelCls = {
        user:  'text-gray-400 text-xs mt-1',
        bot:   'text-violet-400 text-xs mt-1 text-right',
        agent: 'text-indigo-200 text-xs mt-1 text-right',
    };
    var label = {
        user:  'Ziyaretçi',
        bot:   'AI',
        agent: 'Temsilci',
    };

    var role   = msg.role in wrapCls ? msg.role : 'bot';
    var time   = msg.created_at ? new Date(msg.created_at).toLocaleTimeString('tr-TR', {hour:'2-digit', minute:'2-digit'}) : '';

    var wrap   = document.createElement('div');
    wrap.className = wrapCls[role];

    var bubble = document.createElement('div');
    bubble.className = bubbleCls[role];
    bubble.innerHTML  = '<p>' + escHtml(msg.content) + '</p>'
                      + '<p class="' + labelCls[role] + '">' + label[role] + (time ? ' · ' + time : '') + '</p>';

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
        var btnTake = document.getElementById('btn-takeover');
        if (btnTake) btnTake.remove();
        var btns = document.getElementById('action-btns');
        var hbBtn = document.createElement('button');
        hbBtn.id = 'btn-handback';
        hbBtn.setAttribute('onclick', 'handBackToBot()');
        hbBtn.className = 'text-sm font-medium text-violet-600 hover:text-violet-800 border border-violet-200 px-4 py-2 rounded-lg transition';
        hbBtn.textContent = 'Yapay Zekaya Devret';
        btns.insertBefore(hbBtn, btns.firstChild);
    });
}

function handBackToBot() {
    fetch(handBackUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
        body: '{}',
    })
    .then(function (r) { return r.json(); })
    .then(function () {
        document.getElementById('conv-status').textContent = 'Bot';
        document.getElementById('conv-status').className   = 'text-sm font-medium capitalize text-indigo-600';
        var btnHb = document.getElementById('btn-handback');
        if (btnHb) btnHb.remove();
        var btns = document.getElementById('action-btns');
        var tkBtn = document.createElement('button');
        tkBtn.id = 'btn-takeover';
        tkBtn.setAttribute('onclick', 'takeOver()');
        tkBtn.className = 'text-sm font-medium text-indigo-600 hover:text-indigo-800 border border-indigo-200 px-4 py-2 rounded-lg transition';
        tkBtn.textContent = 'Devral';
        btns.insertBefore(tkBtn, btns.firstChild);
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
