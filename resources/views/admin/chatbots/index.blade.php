@extends('layouts.admin')

@section('title', 'Chatbotlar')

@section('content')

<div class="flex items-center justify-between mb-6">
    <h2 class="text-xl font-semibold text-gray-800">Chatbotlar</h2>
    <a href="{{ route('admin.chatbots.create') }}"
       class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        Yeni Chatbot
    </a>
</div>

<div class="bg-white rounded-xl shadow-sm overflow-hidden">
    <table class="min-w-full divide-y divide-gray-100">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Ad</th>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">API Key</th>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Mod</th>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Durum</th>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Konuşmalar</th>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Oluşturulma</th>
                <th class="px-6 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($chatbots as $chatbot)
            <tr class="hover:bg-gray-50 transition">
                <td class="px-6 py-4 font-medium text-gray-800">{{ $chatbot->name }}</td>
                <td class="px-6 py-4 font-mono text-xs text-gray-500">
                    {{ substr($chatbot->api_key, 0, 8) }}…{{ substr($chatbot->api_key, -4) }}
                </td>
                <td class="px-6 py-4">
                    @include('admin.chatbots._mode_badge', ['mode' => $chatbot->mode])
                </td>
                <td class="px-6 py-4">
                    @if($chatbot->is_active)
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-700">Aktif</span>
                    @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-500">Pasif</span>
                    @endif
                </td>
                <td class="px-6 py-4 text-gray-600">{{ number_format($chatbot->conversations_count) }}</td>
                <td class="px-6 py-4 text-sm text-gray-500">{{ $chatbot->created_at->format('d.m.Y') }}</td>
                <td class="px-6 py-4 text-right">
                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('admin.chatbots.show', $chatbot) }}"
                           class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">Detay</a>
                        <a href="{{ route('admin.chatbots.edit', $chatbot) }}"
                           class="text-sm text-gray-500 hover:text-gray-700 font-medium">Düzenle</a>
                        <form method="POST" action="{{ route('admin.chatbots.destroy', $chatbot) }}"
                              onsubmit="return confirm('Bu chatbotu silmek istediğinize emin misiniz?\n\nEmbed kodunu web sitenizden kaldırmayı unutmayın.')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-sm text-red-500 hover:text-red-700 font-medium">Sil</button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="px-6 py-12 text-center text-gray-400">
                    Henüz chatbot oluşturulmadı.
                    <a href="{{ route('admin.chatbots.create') }}" class="text-indigo-600 hover:underline ml-1">İlk chatbotu oluştur</a>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

@endsection
