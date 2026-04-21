@extends('layouts.admin')

@section('title', $chatbot->name . ' — Analitik')

@section('content')

<div class="flex items-center gap-3 mb-6">
    <a href="{{ route('admin.chatbots.show', $chatbot) }}" class="text-gray-400 hover:text-gray-600">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
    </a>
    <h2 class="text-xl font-semibold text-gray-800">{{ $chatbot->name }} — Son 30 Gün</h2>
</div>

{{-- Özet Kartlar --}}
<div class="grid grid-cols-2 xl:grid-cols-5 gap-4 mb-8">
    @foreach([
        ['Konuşmalar',    $totals['conversations'],   'indigo'],
        ['Mesajlar',      $totals['messages'],         'blue'],
        ['Tekil Ziyaret', $totals['unique_visitors'],  'green'],
        ['Bot Çözdü',     $totals['bot_handled'],      'purple'],
        ['Temsilci Çözdü',$totals['agent_handled'],    'orange'],
    ] as [$label, $value, $color])
    <div class="bg-white rounded-xl shadow-sm p-5">
        <p class="text-xs text-gray-400 mb-1">{{ $label }}</p>
        <p class="text-2xl font-bold text-{{ $color }}-600">{{ number_format($value) }}</p>
    </div>
    @endforeach
</div>

{{-- Çizgi Grafik --}}
<div class="bg-white rounded-xl shadow-sm p-6 mb-8">
    <h3 class="text-sm font-semibold text-gray-600 mb-4">Günlük Konuşma & Mesaj</h3>
    <div class="h-72">
        <canvas id="analyticsChart"></canvas>
    </div>
</div>

{{-- Günlük Tablo --}}
<div class="bg-white rounded-xl shadow-sm overflow-hidden">
    <table class="min-w-full divide-y divide-gray-100">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Tarih</th>
                <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Konuşmalar</th>
                <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Mesajlar</th>
                <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Tekil Ziyaret</th>
                <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Bot</th>
                <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Temsilci</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($rows->sortByDesc('date') as $row)
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-3 text-sm text-gray-700">{{ \Carbon\Carbon::parse($row->date)->format('d M Y') }}</td>
                <td class="px-6 py-3 text-sm text-right text-gray-700">{{ number_format($row->total_conversations) }}</td>
                <td class="px-6 py-3 text-sm text-right text-gray-700">{{ number_format($row->total_messages) }}</td>
                <td class="px-6 py-3 text-sm text-right text-gray-700">{{ number_format($row->unique_visitors) }}</td>
                <td class="px-6 py-3 text-sm text-right text-gray-600">{{ number_format($row->bot_handled) }}</td>
                <td class="px-6 py-3 text-sm text-right text-gray-600">{{ number_format($row->agent_handled) }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="px-6 py-10 text-center text-gray-400 text-sm">
                    Henüz analitik verisi yok. Veriler her gece 00:30'da toplanır.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<script>
(function () {
    var data = @json($conversationChart);
    var ctx  = document.getElementById('analyticsChart').getContext('2d');

    // Her 5. etiketi göster, mobilde okunabilir olsun
    var labels = data.map(function (d, i) { return i % 5 === 0 ? d.label : ''; });

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label:           'Konuşmalar',
                    data:            data.map(function (d) { return d.conversations; }),
                    borderColor:     '#6366f1',
                    backgroundColor: '#6366f122',
                    borderWidth:     2,
                    pointRadius:     2,
                    tension:         0.35,
                    fill:            true,
                },
                {
                    label:           'Mesajlar',
                    data:            data.map(function (d) { return d.messages; }),
                    borderColor:     '#3b82f6',
                    backgroundColor: 'transparent',
                    borderWidth:     2,
                    pointRadius:     2,
                    tension:         0.35,
                },
            ],
        },
        options: {
            responsive:          true,
            maintainAspectRatio: false,
            interaction:         { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'top', labels: { boxWidth: 12, font: { size: 12 } } },
            },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1 } },
                x: { ticks: { maxRotation: 0 } },
            },
        },
    });
})();
</script>

@endsection
