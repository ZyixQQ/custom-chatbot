@extends('layouts.admin')

@section('title', $chatbot->name . ' — Kaynaklar')

@section('content')

<div class="flex items-center justify-between mb-6">
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.chatbots.show', $chatbot) }}" class="text-gray-400 hover:text-gray-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <h2 class="text-xl font-semibold text-gray-800">{{ $chatbot->name }} — Kaynaklar</h2>
    </div>
    <a href="{{ route('admin.chatbots.sources.create', $chatbot) }}"
       class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        Kaynak Ekle
    </a>
</div>

<div class="bg-white rounded-xl shadow-sm overflow-hidden">
    <table class="min-w-full divide-y divide-gray-100">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Başlık</th>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Tür</th>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Durum</th>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Chunk</th>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Son Sync</th>
                <th class="px-6 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($sources as $source)
            <tr class="hover:bg-gray-50 transition">
                <td class="px-6 py-4">
                    <p class="font-medium text-gray-800 text-sm">{{ $source->title }}</p>
                    @if($source->source_url)
                        <p class="text-xs text-gray-400 truncate max-w-xs mt-0.5">{{ $source->source_url }}</p>
                    @endif
                    @if($source->error_message)
                        <p class="text-xs text-red-500 mt-0.5">{{ Str::limit($source->error_message, 80) }}</p>
                    @endif
                </td>
                <td class="px-6 py-4">
                    @php
                        $typeMap = ['url'=>['URL','blue'], 'pdf'=>['PDF','red'], 'text'=>['Metin','green']];
                        [$typeLabel, $typeColor] = $typeMap[$source->type] ?? [$source->type, 'gray'];
                    @endphp
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium
                                 bg-{{ $typeColor }}-100 text-{{ $typeColor }}-700">
                        {{ $typeLabel }}
                    </span>
                </td>
                <td class="px-6 py-4">
                    @php
                        $statusMap = [
                            'pending'    => ['Bekliyor',  'gray'],
                            'processing' => ['İşleniyor', 'yellow'],
                            'ready'      => ['Hazır',     'green'],
                            'failed'     => ['Hata',      'red'],
                        ];
                        [$statusLabel, $statusColor] = $statusMap[$source->status] ?? [$source->status, 'gray'];
                    @endphp
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium
                                 bg-{{ $statusColor }}-100 text-{{ $statusColor }}-700">
                        {{ $statusLabel }}
                    </span>
                </td>
                <td class="px-6 py-4 text-sm text-gray-600">{{ $source->chunk_count }}</td>
                <td class="px-6 py-4 text-sm text-gray-500">
                    {{ $source->last_synced_at ? $source->last_synced_at->diffForHumans() : '—' }}
                </td>
                <td class="px-6 py-4 text-right">
                    <div class="flex items-center justify-end gap-3">
                        <form method="POST"
                              action="{{ route('admin.chatbots.sources.sync', [$chatbot, $source]) }}">
                            @csrf
                            <button type="submit"
                                    class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">
                                Yenile
                            </button>
                        </form>
                        <form method="POST"
                              action="{{ route('admin.chatbots.sources.destroy', [$chatbot, $source]) }}"
                              onsubmit="return confirm('Kaynağı silmek istediğinize emin misiniz?')">
                            @csrf @method('DELETE')
                            <button type="submit"
                                    class="text-sm text-red-500 hover:text-red-700 font-medium">
                                Sil
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="px-6 py-12 text-center text-gray-400">
                    Henüz kaynak eklenmedi.
                    <a href="{{ route('admin.chatbots.sources.create', $chatbot) }}"
                       class="text-indigo-600 hover:underline ml-1">İlk kaynağı ekle</a>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

@endsection
