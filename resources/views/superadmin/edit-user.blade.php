@extends('layouts.admin')

@section('title', $user->name . ' — Düzenle')

@section('content')
<div class="max-w-3xl space-y-6">

    <div class="flex items-center gap-3">
        <a href="{{ route('superadmin.users') }}" class="text-gray-400 hover:text-gray-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <h2 class="text-xl font-semibold text-gray-800">{{ $user->name }}</h2>
        @if($user->is_suspended)
            <span class="px-2 py-0.5 bg-red-100 text-red-700 text-xs rounded-full">Askıda</span>
        @else
            <span class="px-2 py-0.5 bg-green-100 text-green-700 text-xs rounded-full">Aktif</span>
        @endif
    </div>

    @if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-3 rounded-lg">
        {{ session('success') }}
    </div>
    @endif

    {{-- Ana form --}}
    <div class="bg-white rounded-xl border border-gray-200 p-6">
        <h3 class="text-sm font-semibold text-gray-700 mb-5 pb-3 border-b border-gray-100">Hesap Bilgileri</h3>

        <form method="POST" action="{{ route('superadmin.users.update', $user) }}" class="space-y-5">
            @csrf @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Ad Soyad</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500">
                    @error('name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">E-posta</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500">
                    @error('email') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">
                    Yeni Şifre <span class="text-gray-400 font-normal">(boş bırakılırsa değişmez)</span>
                </label>
                <input type="text" name="password"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500"
                       placeholder="En az 8 karakter">
                @error('password') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div class="border-t border-gray-100 pt-5 grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Maksimum Bot Sayısı</label>
                    <input type="number" name="max_bots" value="{{ old('max_bots', $user->max_bots ?? 1) }}"
                           min="0" max="999" required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500">
                    <p class="mt-1 text-xs text-gray-400">Şu an {{ $chatbots->count() }} botu var.</p>
                    @error('max_bots') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-2">İzinli Kanallar</label>
                    @php $userChannels = $user->allowed_channels ?? ['widget']; @endphp
                    <div class="space-y-2">
                        <label class="flex items-center gap-2 text-sm text-gray-400 cursor-not-allowed">
                            <input type="checkbox" checked disabled class="rounded">
                            Widget <span class="text-xs">(her zaman dahil)</span>
                        </label>
                        <input type="hidden" name="allowed_channels[]" value="widget">
                        <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                            <input type="checkbox" name="allowed_channels[]" value="telegram"
                                   {{ in_array('telegram', $userChannels) ? 'checked' : '' }} class="rounded text-blue-500">
                            Telegram Bot
                        </label>
                        <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                            <input type="checkbox" name="allowed_channels[]" value="whatsapp"
                                   {{ in_array('whatsapp', $userChannels) ? 'checked' : '' }} class="rounded text-green-500">
                            WhatsApp Business
                        </label>
                    </div>
                </div>
            </div>

            <div class="border-t border-gray-100 pt-4 flex items-center justify-between">
                <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                    <input type="checkbox" name="is_suspended" value="1"
                           {{ $user->is_suspended ? 'checked' : '' }} class="rounded text-red-500">
                    Hesabı askıya al
                </label>
                <button type="submit"
                        class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-6 py-2 rounded-lg transition">
                    Kaydet
                </button>
            </div>
        </form>
    </div>

    {{-- Botları --}}
    <div class="bg-white rounded-xl border border-gray-200 p-6">
        <h3 class="text-sm font-semibold text-gray-700 mb-4 pb-3 border-b border-gray-100">
            Botları <span class="text-gray-400 font-normal">({{ $chatbots->count() }})</span>
        </h3>

        @forelse($chatbots as $chatbot)
        <div class="flex items-center justify-between py-3 {{ ! $loop->last ? 'border-b border-gray-100' : '' }}">
            <div class="flex items-center gap-3">
                <div class="w-2 h-2 rounded-full {{ $chatbot->is_active ? 'bg-green-400' : 'bg-gray-300' }}"></div>
                <div>
                    <p class="text-sm font-medium text-gray-800">{{ $chatbot->name }}</p>
                    <p class="text-xs text-gray-400">{{ $chatbot->conversations_count }} konuşma · {{ ucfirst($chatbot->mode) }}</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                @php $ch = []; if($chatbot->tg_bot_token) $ch[] = 'TG'; if($chatbot->wa_phone_number_id) $ch[] = 'WA'; @endphp
                @foreach($ch as $label)
                <span class="text-xs px-1.5 py-0.5 bg-gray-100 text-gray-500 rounded">{{ $label }}</span>
                @endforeach
                <form method="POST" action="{{ route('admin.chatbots.destroy', $chatbot) }}">
                    @csrf @method('DELETE')
                    <button type="submit" onclick="return confirm('Bu botu silmek istediğinizden emin misiniz?')"
                            class="text-xs text-red-500 hover:text-red-700 border border-red-200 px-2 py-1 rounded transition">
                        Sil
                    </button>
                </form>
            </div>
        </div>
        @empty
        <p class="text-sm text-gray-400">Henüz bot yok.</p>
        @endforelse
    </div>

    {{-- Meta --}}
    <div class="text-xs text-gray-400 px-1 space-y-1">
        <p>Kayıt: {{ $user->created_at->format('d.m.Y H:i') }}</p>
        <p>Son güncelleme: {{ $user->updated_at->format('d.m.Y H:i') }}</p>
        <p>E-posta doğrulama: {{ $user->email_verified_at ? $user->email_verified_at->format('d.m.Y H:i') : 'Doğrulanmamış' }}</p>
    </div>

</div>
@endsection
