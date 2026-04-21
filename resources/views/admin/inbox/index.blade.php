@extends('layouts.admin')

@section('title', $chatbot->name . ' — Gelen Kutusu')

@section('content')

<div class="flex items-center justify-between mb-6">
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.chatbots.show', $chatbot) }}" class="text-gray-400 hover:text-gray-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <h2 class="text-xl font-semibold text-gray-800">Gelen Kutusu</h2>
        <span id="inbox-badge" class="hidden items-center justify-center bg-red-500 text-white text-xs font-bold rounded-full min-w-5 h-5 px-1.5"></span>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm overflow-hidden">
    <table class="min-w-full divide-y divide-gray-100">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Ziyaretçi</th>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Durum</th>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Okunmamış</th>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Son Aktivite</th>
                <th class="px-6 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($conversations as $conv)
            <tr class="hover:bg-gray-50 transition {{ $conv->unread_agent > 0 ? 'bg-indigo-50/40' : '' }}">
                <td class="px-6 py-4">
                    <p class="font-mono text-xs text-gray-500">{{ substr($conv->session_id, 0, 12) }}…</p>
                    @if($conv->visitor_ip)
                        <p class="text-xs text-gray-400 mt-0.5">{{ $conv->visitor_ip }}</p>
                    @endif
                </td>
                <td class="px-6 py-4">
                    @php
                        $sc = $conv->status === 'agent' ? ['Temsilci','green'] : ['Bekliyor','yellow'];
                    @endphp
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-{{ $sc[1] }}-100 text-{{ $sc[1] }}-700">
                        {{ $sc[0] }}
                    </span>
                </td>
                <td class="px-6 py-4">
                    @if($conv->unread_agent > 0)
                        <span class="inline-flex items-center justify-center bg-red-500 text-white text-xs font-bold rounded-full w-6 h-6">
                            {{ $conv->unread_agent > 9 ? '9+' : $conv->unread_agent }}
                        </span>
                    @else
                        <span class="text-gray-300">—</span>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm text-gray-500">
                    {{ $conv->last_message_at ? $conv->last_message_at->diffForHumans() : '—' }}
                </td>
                <td class="px-6 py-4 text-right">
                    <a href="{{ route('admin.chatbots.inbox.show', [$chatbot, $conv]) }}"
                       class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">
                        Yanıtla
                    </a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="px-6 py-12 text-center text-gray-400">
                    Gelen kutunuz boş.
                </td>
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

<script>
(function () {
    var prevCount = null;
    var badge     = document.getElementById('inbox-badge');

    function pollCount() {
        fetch('{{ route('admin.chatbots.inbox.count', $chatbot) }}')
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.count > 0) {
                    badge.textContent    = data.count > 9 ? '9+' : data.count;
                    badge.style.display  = 'flex';
                } else {
                    badge.style.display = 'none';
                }
                if (prevCount !== null && data.count !== prevCount) {
                    window.location.reload();
                }
                prevCount = data.count;
            })
            .catch(function () {});
    }

    setInterval(pollCount, 5000);
    pollCount();
})();
</script>

@endsection
