@extends('layouts.admin')

@section('title', $chatbot->name . ' — Konuşmalar')

@section('content')

<div class="flex items-center justify-between mb-6">
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.chatbots.show', $chatbot) }}" class="text-gray-400 hover:text-gray-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <h2 class="text-xl font-semibold text-gray-800">{{ $chatbot->name }} — Konuşmalar</h2>
    </div>
    <a href="{{ route('admin.chatbots.conversations.export', $chatbot) }}"
       class="inline-flex items-center gap-1.5 text-sm px-4 py-2 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 text-gray-700">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
        </svg>
        CSV İndir
    </a>
</div>

{{-- Filters --}}
<form method="GET" class="bg-white rounded-xl shadow-sm p-4 mb-6 flex flex-wrap gap-3 items-end">
    <div>
        <label class="block text-xs font-medium text-gray-500 mb-1">Durum</label>
        <select name="status" class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400">
            <option value="">Tümü</option>
            @foreach(['open'=>'Açık','bot'=>'Bot','agent'=>'Temsilci','closed'=>'Kapalı'] as $val => $lbl)
                <option value="{{ $val }}" {{ request('status') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-xs font-medium text-gray-500 mb-1">Başlangıç</label>
        <input type="date" name="from" value="{{ request('from') }}"
               class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400">
    </div>
    <div>
        <label class="block text-xs font-medium text-gray-500 mb-1">Bitiş</label>
        <input type="date" name="to" value="{{ request('to') }}"
               class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400">
    </div>
    <div>
        <label class="block text-xs font-medium text-gray-500 mb-1">Session ID</label>
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Ara..."
               class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400">
    </div>
    <button type="submit"
            class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-1.5 rounded-lg transition">
        Filtrele
    </button>
    @if(request()->hasAny(['status','from','to','search']))
        <a href="{{ route('admin.chatbots.conversations.index', $chatbot) }}"
           class="text-sm text-gray-500 hover:text-gray-700 py-1.5">Temizle</a>
    @endif
</form>

<div class="bg-white rounded-xl shadow-sm overflow-hidden">
    <table class="min-w-full divide-y divide-gray-100">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Session</th>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Durum</th>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Mod</th>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Mesajlar</th>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Son Aktivite</th>
                <th class="px-6 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($conversations as $conv)
            <tr class="hover:bg-gray-50 transition">
                <td class="px-6 py-4 font-mono text-xs text-gray-500">
                    {{ substr($conv->session_id, 0, 8) }}…
                    @if($conv->visitor_ip)
                        <span class="text-gray-400 ml-1">{{ $conv->visitor_ip }}</span>
                    @endif
                </td>
                <td class="px-6 py-4">
                    @php
                        $sm = ['open'=>['Açık','gray'],'bot'=>['Bot','indigo'],'agent'=>['Temsilci','green'],'closed'=>['Kapalı','red']];
                        [$sl, $sc] = $sm[$conv->status] ?? [$conv->status,'gray'];
                    @endphp
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-{{ $sc }}-100 text-{{ $sc }}-700">
                        {{ $sl }}
                    </span>
                </td>
                <td class="px-6 py-4">
                    @include('admin.chatbots._mode_badge', ['mode' => $chatbot->mode])
                </td>
                <td class="px-6 py-4 text-sm text-gray-600">{{ $conv->messages_count }}</td>
                <td class="px-6 py-4 text-sm text-gray-500">
                    {{ $conv->last_message_at ? $conv->last_message_at->diffForHumans() : '—' }}
                </td>
                <td class="px-6 py-4 text-right">
                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('admin.chatbots.conversations.show', [$chatbot, $conv]) }}"
                           class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">Detay</a>
                        <form method="POST"
                              action="{{ route('admin.chatbots.conversations.destroy', [$chatbot, $conv]) }}"
                              onsubmit="return confirm('Konuşmayı silmek istediğinize emin misiniz?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-sm text-red-500 hover:text-red-700 font-medium">Sil</button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="px-6 py-12 text-center text-gray-400">Henüz konuşma yok.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    @if($conversations->hasPages())
    <div class="px-6 py-4 border-t border-gray-100">
        {{ $conversations->links() }}
    </div>
    @endif
</div>

@endsection
