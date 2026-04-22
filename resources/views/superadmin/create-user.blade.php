@extends('layouts.admin')

@section('title', 'Yeni Müşteri Ekle')

@section('content')
<div class="max-w-lg">
    <div class="flex items-center gap-3 mb-6">
        <a href="{{ route('superadmin.users') }}" class="text-gray-400 hover:text-gray-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <h2 class="text-xl font-semibold text-gray-800">Yeni Müşteri Ekle</h2>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 p-6">
        <form method="POST" action="{{ route('superadmin.users.store') }}" class="space-y-5">
            @csrf

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Ad Soyad</label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                @error('name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">E-posta</label>
                <input type="email" name="email" value="{{ old('email') }}" required
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                @error('email') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Şifre</label>
                <input type="text" name="password" required
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                       placeholder="En az 8 karakter">
                <p class="mt-1 text-xs text-gray-400">Müşteriye bu şifreyi iletmeyi unutma.</p>
                @error('password') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Maksimum Bot Sayısı</label>
                <input type="number" name="max_bots" value="{{ old('max_bots', 1) }}" min="1" max="999" required
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500">
                <p class="mt-1 text-xs text-gray-400">Müşteri kaç bot oluşturabilsin?</p>
                @error('max_bots') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">İzinli Kanallar</label>
                <div class="space-y-2">
                    <label class="flex items-center gap-2 text-sm text-gray-500 cursor-not-allowed">
                        <input type="checkbox" checked disabled class="rounded text-indigo-500">
                        Web Widget <span class="text-xs text-gray-400">(her zaman dahil)</span>
                    </label>
                    <input type="hidden" name="allowed_channels[]" value="widget">
                    <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                        <input type="checkbox" name="allowed_channels[]" value="telegram"
                               {{ old('allowed_channels') && in_array('telegram', old('allowed_channels')) ? 'checked' : '' }}
                               class="rounded text-blue-500">
                        Telegram Bot
                    </label>
                    <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                        <input type="checkbox" name="allowed_channels[]" value="whatsapp"
                               {{ old('allowed_channels') && in_array('whatsapp', old('allowed_channels')) ? 'checked' : '' }}
                               class="rounded text-green-500">
                        WhatsApp Business
                    </label>
                </div>
                @error('allowed_channels') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div class="pt-2">
                <button type="submit"
                        class="w-full bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-5 py-2.5 rounded-lg transition">
                    Müşteri Hesabı Oluştur
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
