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
                    <th class="px-6 py-3 text-left">Botlar</th>
                    <th class="px-6 py-3 text-left">Plan</th>
                    <th class="px-6 py-3 text-left">Durum</th>
                    <th class="px-6 py-3 text-left">İşlemler</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($users as $user)
                <tr class="hover:bg-gray-50 {{ $user->is_suspended ? 'opacity-60' : '' }}">
                    <td class="px-6 py-3">
                        <p class="font-medium text-gray-800">{{ $user->name }}
                            @if($user->is_admin) <span class="ml-1 px-1.5 py-0.5 bg-red-100 text-red-700 text-xs rounded">Admin</span> @endif
                        </p>
                        <p class="text-xs text-gray-400">{{ $user->email }}</p>
                    </td>
                    <td class="px-6 py-3 text-gray-600">{{ $user->chatbots_count }}</td>
                    <td class="px-6 py-3">
                        <form method="POST" action="{{ route('superadmin.users.plan', $user) }}" class="flex gap-1 items-center">
                            @csrf
                            <select name="plan" onchange="this.form.submit()"
                                    class="text-xs border border-gray-200 rounded px-2 py-1 bg-white">
                                @foreach(['free','starter','pro','enterprise'] as $p)
                                    <option value="{{ $p }}" {{ $user->plan === $p ? 'selected' : '' }}>{{ ucfirst($p) }}</option>
                                @endforeach
                            </select>
                        </form>
                    </td>
                    <td class="px-6 py-3">
                        @if($user->is_suspended)
                            <span class="px-2 py-0.5 bg-red-100 text-red-700 text-xs rounded-full">Askıda</span>
                        @else
                            <span class="px-2 py-0.5 bg-green-100 text-green-700 text-xs rounded-full">Aktif</span>
                        @endif
                    </td>
                    <td class="px-6 py-3">
                        @if(! $user->is_admin)
                        <form method="POST" action="{{ route('superadmin.users.suspend', $user) }}" class="inline">
                            @csrf
                            <button type="submit"
                                    class="text-xs px-3 py-1 rounded border
                                           {{ $user->is_suspended ? 'border-green-300 text-green-700 hover:bg-green-50' : 'border-red-300 text-red-700 hover:bg-red-50' }}">
                                {{ $user->is_suspended ? 'Aktifleştir' : 'Askıya Al' }}
                            </button>
                        </form>
                        @endif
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
