@extends('layouts.admin')

@section('title', 'Konuşma Detayı')

@section('content')

<div class="flex items-center justify-between mb-6">
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.chatbots.conversations.index', $chatbot) }}" class="text-gray-400 hover:text-gray-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <h2 class="text-xl font-semibold text-gray-800">Konuşma Detayı</h2>
    </div>
    <form method="POST"
          action="{{ route('admin.chatbots.conversations.destroy', [$chatbot, $conversation]) }}"
          onsubmit="return confirm('Bu konuşmayı silmek istediğinize emin misiniz?')">
        @csrf @method('DELETE')
        <button type="submit"
                class="text-sm font-medium text-red-600 hover:text-red-800 border border-red-200 px-4 py-2 rounded-lg transition">
            Sil
        </button>
    </form>
</div>

<div class="grid grid-cols-1 xl:grid-cols-4 gap-6">

    {{-- Chat thread --}}
    <div class="xl:col-span-3 bg-white rounded-xl shadow-sm flex flex-col" style="min-height: 520px;">
        <div class="flex-1 overflow-y-auto p-6 space-y-3">
            @foreach($messages as $msg)
                @if($msg->role === 'user')
                    <div class="flex justify-end">
                        <div class="max-w-lg bg-indigo-600 text-white rounded-2xl rounded-br-sm px-4 py-2.5 text-sm">
                            {{ $msg->content }}
                            <p class="text-indigo-200 text-xs mt-1">{{ $msg->created_at->format('H:i') }}</p>
                        </div>
                    </div>
                @elseif($msg->role === 'bot')
                    <div class="flex justify-start">
                        <div class="max-w-lg bg-gray-100 text-gray-800 rounded-2xl rounded-bl-sm px-4 py-2.5 text-sm">
                            {{ $msg->content }}
                            <p class="text-gray-400 text-xs mt-1">AI · {{ $msg->created_at->format('H:i') }}</p>
                        </div>
                    </div>
                @else
                    <div class="flex justify-start">
                        <div class="max-w-lg bg-blue-100 text-blue-900 rounded-2xl rounded-bl-sm px-4 py-2.5 text-sm">
                            <strong class="font-medium">Temsilci:</strong> {{ $msg->content }}
                            <p class="text-blue-400 text-xs mt-1">{{ $msg->created_at->format('H:i') }}</p>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    </div>

    {{-- Meta panel --}}
    <div class="space-y-4">
        <div class="bg-white rounded-xl shadow-sm p-5">
            <h3 class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-3">Konuşma Bilgisi</h3>
            <dl class="space-y-2 text-sm">
                <div>
                    <dt class="text-xs text-gray-400">Durum</dt>
                    <dd class="font-medium text-gray-700 capitalize">{{ $conversation->status }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-400">Mesaj Sayısı</dt>
                    <dd class="font-medium text-gray-700">{{ $messages->count() }}</dd>
                </div>
                @if($conversation->handled_by)
                <div>
                    <dt class="text-xs text-gray-400">Devralan</dt>
                    <dd class="font-medium text-gray-700">{{ $conversation->handled_by }}</dd>
                </div>
                @endif
                <div>
                    <dt class="text-xs text-gray-400">Başlangıç</dt>
                    <dd class="text-gray-600">{{ $conversation->created_at->format('d.m.Y H:i') }}</dd>
                </div>
            </dl>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-5">
            <h3 class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-3">Ziyaretçi</h3>
            <dl class="space-y-2 text-sm">
                <div>
                    <dt class="text-xs text-gray-400">IP</dt>
                    <dd class="text-gray-600 font-mono text-xs">{{ $conversation->visitor_ip ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-400">Session</dt>
                    <dd class="text-gray-600 font-mono text-xs break-all">{{ $conversation->session_id }}</dd>
                </div>
                @if($conversation->visitor_ua)
                <div>
                    <dt class="text-xs text-gray-400">User Agent</dt>
                    <dd class="text-gray-500 text-xs break-all">{{ Str::limit($conversation->visitor_ua, 80) }}</dd>
                </div>
                @endif
            </dl>
        </div>
    </div>

</div>

@endsection
