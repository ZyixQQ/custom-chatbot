@extends('layouts.admin')

@section('title', 'Gelen Kutusu')

@section('content')
<div class="max-w-5xl mx-auto">

    <div class="flex items-center justify-between mb-6">
        <h2 class="text-xl font-semibold text-gray-800">Gelen Kutusu</h2>
        <span class="text-sm text-gray-400">Tüm botlar</span>
    </div>

    {{-- Filtre sekmeleri --}}
    <div class="flex gap-1 mb-6 bg-white border border-gray-200 rounded-xl p-1 w-fit">
        @foreach([
            ['active',  'Tümü',           $counts['active']],
            ['waiting', 'Bekliyor',        $counts['waiting']],
            ['bot',     'Bot Yanıtlıyor',  $counts['bot']],
            ['mine',    'Bende',           $counts['mine']],
            ['closed',  'Kapalı',          null],
        ] as [$key, $label, $count])
        <a href="{{ route('admin.inbox', ['filter' => $key]) }}"
           class="px-4 py-1.5 rounded-lg text-sm font-medium transition flex items-center gap-1.5
                  {{ $filter === $key ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:bg-gray-100' }}">
            {{ $label }}
            @if($count !== null && $count > 0)
                <span class="text-xs rounded-full px-1.5 py-0.5
                             {{ $filter === $key ? 'bg-indigo-500 text-white' : 'bg-gray-100 text-gray-600' }}">
                    {{ $count }}
                </span>
            @endif
        </a>
        @endforeach
    </div>

    {{-- Konuşma listesi --}}
    <div class="bg-white rounded-xl border border-gray-200 divide-y divide-gray-100">
        @forelse($conversations as $conv)
        @php
            $statusColor = match($conv->status) {
                'open'   => 'bg-amber-100 text-amber-700',
                'agent'  => 'bg-green-100 text-green-700',
                'bot'    => 'bg-indigo-100 text-indigo-700',
                'closed' => 'bg-gray-100 text-gray-500',
                default  => 'bg-gray-100 text-gray-500',
            };
            $statusLabel = match($conv->status) {
                'open'   => 'Bekliyor',
                'agent'  => 'Temsilci',
                'bot'    => 'Bot',
                'closed' => 'Kapalı',
                default  => $conv->status,
            };
        @endphp
        <a href="{{ route('admin.chatbots.inbox.show', [$conv->chatbot, $conv]) }}"
           class="flex items-center gap-4 px-5 py-4 hover:bg-gray-50 transition group">

            {{-- Okunmamış göstergesi --}}
            <div class="flex-shrink-0 w-2 h-2 rounded-full {{ $conv->unread_agent > 0 ? 'bg-indigo-500' : 'bg-transparent' }}"></div>

            {{-- Ana içerik --}}
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 mb-0.5">
                    <span class="text-xs font-medium text-gray-400">{{ $conv->chatbot->name }}</span>
                    <span class="text-gray-200">·</span>
                    <span class="text-xs font-mono text-gray-400">{{ substr($conv->session_id, 0, 8) }}…</span>
                </div>
                <p class="text-sm text-gray-700 truncate font-{{ $conv->unread_agent > 0 ? 'semibold' : 'normal' }}">
                    @php
                        $lastMsg = $conv->messages()->latest()->first();
                    @endphp
                    {{ $lastMsg ? \Illuminate\Support\Str::limit($lastMsg->content, 80) : '(mesaj yok)' }}
                </p>
            </div>

            {{-- Sağ meta --}}
            <div class="flex-shrink-0 flex flex-col items-end gap-1.5">
                <span class="text-xs px-2 py-0.5 rounded-full font-medium {{ $statusColor }}">{{ $statusLabel }}</span>
                <span class="text-xs text-gray-400">
                    {{ $conv->last_message_at ? $conv->last_message_at->diffForHumans() : $conv->created_at->diffForHumans() }}
                </span>
                @if($conv->unread_agent > 0)
                    <span class="text-xs bg-indigo-600 text-white rounded-full px-1.5 py-0.5 font-bold">
                        {{ $conv->unread_agent }}
                    </span>
                @endif
            </div>
        </a>
        @empty
        <div class="py-16 text-center text-gray-400">
            <svg class="w-10 h-10 mx-auto mb-3 text-gray-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                      d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
            </svg>
            <p class="text-sm">Bu filtrede konuşma yok.</p>
        </div>
        @endforelse
    </div>

    @if($conversations->hasPages())
    <div class="mt-4">{{ $conversations->withQueryString()->links() }}</div>
    @endif

</div>
@endsection
