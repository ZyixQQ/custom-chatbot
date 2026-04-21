@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')

@if($totalChatbots === 0)
<div class="mb-8 bg-indigo-50 border border-indigo-200 rounded-xl p-8 text-center">
    <div class="w-16 h-16 bg-indigo-100 rounded-full flex items-center justify-center mx-auto mb-4">
        <svg class="w-8 h-8 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
        </svg>
    </div>
    <h3 class="text-lg font-semibold text-indigo-800 mb-2">İlk chatbotunuzu oluşturun</h3>
    <p class="text-sm text-indigo-600 mb-6 max-w-md mx-auto">
        AI, Canlı Destek veya Hibrit modda bir chatbot oluşturun, kaynaklar ekleyerek eğitin ve web sitenize tek satır kod ile ekleyin.
    </p>
    <a href="{{ route('admin.chatbots.create') }}"
       class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-6 py-3 rounded-lg transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        Chatbot Oluştur
    </a>
</div>
@endif

{{-- Plan Banner --}}
@php
    $user = auth()->user();
    $botLimit = $planLimits['bots'];
    $botUsed  = $totalChatbots;
    $botPct   = $botLimit > 0 ? min(100, round($botUsed / $botLimit * 100)) : 0;
    $nearLimit = $botLimit > 0 && $botPct >= 80;
@endphp
<div class="mb-6 bg-white border border-gray-200 rounded-xl px-5 py-4 flex flex-wrap items-center gap-4">
    <div>
        <p class="text-xs text-gray-400">Planınız</p>
        <p class="text-sm font-semibold text-indigo-700">{{ ucfirst($user->plan) }}</p>
    </div>
    <div class="flex-1 min-w-0">
        <div class="flex items-center justify-between text-xs text-gray-500 mb-1">
            <span>Chatbot kullanımı</span>
            <span>{{ $botUsed }} / {{ $botLimit === -1 ? '∞' : $botLimit }}</span>
        </div>
        @if($botLimit > 0)
        <div class="h-1.5 bg-gray-100 rounded-full overflow-hidden">
            <div class="h-full rounded-full {{ $nearLimit ? 'bg-amber-500' : 'bg-indigo-500' }}"
                 style="width: {{ $botPct }}%"></div>
        </div>
        @endif
    </div>
    @if($nearLimit)
    <span class="text-xs text-amber-700 bg-amber-50 border border-amber-200 px-3 py-1 rounded-full">
        Limit dolmak üzere
    </span>
    @endif
</div>

{{-- Stat Cards --}}
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6 mb-8">

    <div class="bg-white rounded-xl shadow-sm p-6 flex items-center gap-4">
        <div class="w-12 h-12 rounded-lg bg-indigo-100 flex items-center justify-center flex-shrink-0">
            <svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
            </svg>
        </div>
        <div>
            <p class="text-sm text-gray-500">Toplam Chatbot</p>
            <p class="text-2xl font-bold text-gray-800">{{ $totalChatbots }}</p>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm p-6 flex items-center gap-4">
        <div class="w-12 h-12 rounded-lg bg-green-100 flex items-center justify-center flex-shrink-0">
            <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M17 8h2a2 2 0 012 2v6a2 2 0 01-2 2h-2v4l-4-4H9a1.994 1.994 0 01-1.414-.586m0 0L11 14h4a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2v4l.586-.586z"/>
            </svg>
        </div>
        <div>
            <p class="text-sm text-gray-500">Bu Ay Konuşmalar</p>
            <p class="text-2xl font-bold text-gray-800">{{ number_format($monthlyConversations) }}</p>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm p-6 flex items-center gap-4">
        <div class="w-12 h-12 rounded-lg bg-blue-100 flex items-center justify-center flex-shrink-0">
            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/>
            </svg>
        </div>
        <div>
            <p class="text-sm text-gray-500">Bu Ay Mesajlar</p>
            <p class="text-2xl font-bold text-gray-800">{{ number_format($monthlyMessages) }}</p>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm p-6 flex items-center gap-4">
        <div class="w-12 h-12 rounded-lg bg-emerald-100 flex items-center justify-center flex-shrink-0">
            <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <div>
            <p class="text-sm text-gray-500">Aktif Botlar</p>
            <p class="text-2xl font-bold text-gray-800">{{ $activeChatbots }}</p>
        </div>
    </div>

</div>

{{-- Chart --}}
<div class="bg-white rounded-xl shadow-sm p-6">
    <h2 class="text-base font-semibold text-gray-700 mb-4">Son 7 Gün — Günlük Konuşmalar</h2>
    <div class="h-64">
        <canvas id="conversationChart"></canvas>
    </div>
</div>

<script>
(function () {
    const data  = @json($chartData);
    const ctx   = document.getElementById('conversationChart').getContext('2d');
    const color = '#6366f1';

    new Chart(ctx, {
        type: 'line',
        data: {
            labels:   data.map(function (d) { return d.label; }),
            datasets: [{
                label:           'Konuşma',
                data:            data.map(function (d) { return d.value; }),
                borderColor:     color,
                backgroundColor: color + '22',
                borderWidth:     2,
                pointRadius:     4,
                tension:         0.35,
                fill:            true,
            }],
        },
        options: {
            responsive:          true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1 } },
            },
        },
    });
})();
</script>

@endsection
