@extends('layouts.admin')

@section('title', 'Super Admin')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <h2 class="text-xl font-bold text-red-700">Super Admin Paneli</h2>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        @foreach([
            ['Kullanıcılar', $totalUsers, 'indigo'],
            ['Chatbotlar', $totalChatbots, 'violet'],
            ['Konuşmalar', $totalConversations, 'sky'],
            ['Mesajlar', $totalMessages, 'emerald'],
        ] as [$label, $value, $color])
        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <p class="text-xs text-gray-500 mb-1">{{ $label }}</p>
            <p class="text-2xl font-bold text-{{ $color }}-600">{{ number_format($value) }}</p>
        </div>
        @endforeach
    </div>

    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
            <h3 class="font-semibold text-gray-700">Son Kayıtlar</h3>
            <a href="{{ route('superadmin.users') }}" class="text-xs text-indigo-600 hover:underline">Tümünü gör →</a>
        </div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                <tr>
                    <th class="px-6 py-3 text-left">Ad</th>
                    <th class="px-6 py-3 text-left">E-posta</th>
                    <th class="px-6 py-3 text-left">Plan</th>
                    <th class="px-6 py-3 text-left">Kayıt</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($recentUsers as $user)
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-3 font-medium text-gray-800">{{ $user->name }}</td>
                    <td class="px-6 py-3 text-gray-500">{{ $user->email }}</td>
                    <td class="px-6 py-3">
                        <span class="px-2 py-0.5 rounded-full text-xs font-medium
                            {{ $user->plan === 'free' ? 'bg-gray-100 text-gray-600' : 'bg-indigo-100 text-indigo-700' }}">
                            {{ ucfirst($user->plan) }}
                        </span>
                    </td>
                    <td class="px-6 py-3 text-gray-400">{{ $user->created_at->format('d.m.Y') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
