@extends('layouts.admin')

@section('title', 'Kullanıcı Yönetimi')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <h2 class="text-xl font-bold text-red-700">Kullanıcı Yönetimi</h2>
        <div class="flex gap-3">
            <a href="{{ route('superadmin.users.create') }}"
               class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
                + Yeni Müşteri
            </a>
            <a href="{{ route('superadmin.dashboard') }}" class="text-sm text-gray-500 hover:text-gray-700 py-2">← Dashboard</a>
        </div>
    </div>

    <form method="GET" class="flex gap-2">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Ad veya e-posta ara..."
               class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
        <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Ara</button>
    </form>

    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                <tr>
                    <th class="px-6 py-3 text-left">Kullanıcı</th>
                    <th class="px-6 py-3 text-left">Mevcut / Max Bot</th>
                    <th class="px-6 py-3 text-left">İzinli Kanallar</th>
                    <th class="px-6 py-3 text-left">Durum</th>
                    <th class="px-6 py-3 text-left">İşlemler</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($users as $user)
                @php $userChannels = $user->allowed_channels ?? ['widget']; @endphp
                <tr class="{{ $user->is_suspended ? 'opacity-60 bg-gray-50' : 'hover:bg-gray-50' }}">
                    <td class="px-6 py-4">
                        <p class="font-medium text-gray-800">{{ $user->name }}
                            @if($user->is_admin) <span class="ml-1 px-1.5 py-0.5 bg-red-100 text-red-700 text-xs rounded">Admin</span> @endif
                        </p>
                        <p class="text-xs text-gray-400">{{ $user->email }}</p>
                    </td>

                    {{-- Bot limiti --}}
                    <td class="px-6 py-4">
                        <form method="POST" action="{{ route('superadmin.users.limits', $user) }}"
                              class="flex flex-wrap items-center gap-2" id="limits-form-{{ $user->id }}">
                            @csrf
                            <input type="number" name="max_bots" value="{{ $user->max_bots ?? 1 }}"
                                   min="0" max="999"
                                   class="w-16 text-sm border border-gray-300 rounded px-2 py-1 text-center focus:ring-1 focus:ring-indigo-400">
                            <span class="text-xs text-gray-400">/ {{ $user->chatbots_count }} aktif</span>

                            {{-- Kanal checkboxları --}}
                            <div class="flex items-center gap-3 ml-1">
                                <label class="flex items-center gap-1 text-xs text-gray-500 cursor-not-allowed" title="Widget her zaman açık">
                                    <input type="checkbox" name="allowed_channels[]" value="widget" checked disabled
                                           class="rounded text-indigo-500">
                                    Widget
                                </label>
                                {{-- hidden widget her zaman gönderilsin --}}
                                <input type="hidden" name="allowed_channels[]" value="widget">
                                <label class="flex items-center gap-1 text-xs text-gray-700 cursor-pointer">
                                    <input type="checkbox" name="allowed_channels[]" value="telegram"
                                           {{ in_array('telegram', $userChannels) ? 'checked' : '' }}
                                           class="rounded text-blue-500">
                                    Telegram
                                </label>
                                <label class="flex items-center gap-1 text-xs text-gray-700 cursor-pointer">
                                    <input type="checkbox" name="allowed_channels[]" value="whatsapp"
                                           {{ in_array('whatsapp', $userChannels) ? 'checked' : '' }}
                                           class="rounded text-green-500">
                                    WhatsApp
                                </label>
                            </div>

                            <button type="submit"
                                    class="text-xs bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-1 rounded transition">
                                Kaydet
                            </button>
                        </form>
                    </td>

                    {{-- Kanal özeti --}}
                    <td class="px-6 py-4">
                        <div class="flex gap-1 flex-wrap">
                            <span class="px-2 py-0.5 bg-indigo-50 text-indigo-700 text-xs rounded-full">Widget</span>
                            @if(in_array('telegram', $userChannels))
                            <span class="px-2 py-0.5 bg-blue-50 text-blue-700 text-xs rounded-full">Telegram</span>
                            @endif
                            @if(in_array('whatsapp', $userChannels))
                            <span class="px-2 py-0.5 bg-green-50 text-green-700 text-xs rounded-full">WhatsApp</span>
                            @endif
                        </div>
                    </td>

                    <td class="px-6 py-4">
                        @if($user->is_suspended)
                            <span class="px-2 py-0.5 bg-red-100 text-red-700 text-xs rounded-full">Askıda</span>
                        @else
                            <span class="px-2 py-0.5 bg-green-100 text-green-700 text-xs rounded-full">Aktif</span>
                        @endif
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-2">
                            <a href="{{ route('superadmin.users.edit', $user) }}"
                               class="text-xs px-3 py-1 rounded border border-indigo-200 text-indigo-600 hover:bg-indigo-50 transition">
                                Düzenle
                            </a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-6 py-10 text-center text-gray-400">Kullanıcı bulunamadı.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
        @if($users->hasPages())
        <div class="px-6 py-4 border-t border-gray-100">
            {{ $users->withQueryString()->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
