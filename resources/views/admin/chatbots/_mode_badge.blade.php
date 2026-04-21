@php
    $map = [
        'ai'     => ['label' => 'AI',          'class' => 'bg-indigo-100 text-indigo-700'],
        'live'   => ['label' => 'Canlı Destek', 'class' => 'bg-orange-100 text-orange-700'],
        'hybrid' => ['label' => 'Hibrit',       'class' => 'bg-purple-100 text-purple-700'],
    ];
    $item = $map[$mode] ?? ['label' => $mode, 'class' => 'bg-gray-100 text-gray-600'];
@endphp
<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $item['class'] }}">
    {{ $item['label'] }}
</span>
