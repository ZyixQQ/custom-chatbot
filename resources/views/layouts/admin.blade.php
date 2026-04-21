<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin') — Chatbot</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        /* Mobil sidebar overlay */
        @media (max-width: 768px) {
            #sidebar { transform: translateX(-100%); transition: transform .25s; position: fixed; z-index: 50; height: 100vh; }
            #sidebar.open { transform: translateX(0); }
            #sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.4); z-index: 49; }
            #sidebar-overlay.open { display: block; }
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen flex">

    {{-- Mobil overlay --}}
    <div id="sidebar-overlay" onclick="closeSidebar()"></div>

    {{-- Sidebar --}}
    <aside id="sidebar" class="w-64 bg-white border-r border-gray-200 flex flex-col min-h-screen shadow-sm flex-shrink-0">
        <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between">
            <span class="font-bold text-lg text-indigo-600">Chatbot Admin</span>
            <button class="md:hidden text-gray-400 hover:text-gray-600" onclick="closeSidebar()">✕</button>
        </div>
        <nav class="flex-1 px-4 py-4 space-y-1">
            <a href="{{ route('admin.dashboard') }}"
               class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium
                      {{ request()->routeIs('admin.dashboard') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-600 hover:bg-gray-50' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                Dashboard
            </a>
            @php
                $inboxCount = \App\Models\ChatbotConversation::whereIn('chatbot_id',
                    auth()->user()->chatbots()->pluck('id')
                )->whereIn('status', ['open', 'agent', 'bot'])->where('unread_agent', '>', 0)->count();
            @endphp
            <a href="{{ route('admin.inbox') }}"
               class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium
                      {{ request()->routeIs('admin.inbox') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-600 hover:bg-gray-50' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
                Gelen Kutusu
                @if($inboxCount > 0)
                    <span class="ml-auto bg-indigo-600 text-white text-xs font-bold rounded-full px-1.5 py-0.5 min-w-[18px] text-center">
                        {{ $inboxCount > 99 ? '99+' : $inboxCount }}
                    </span>
                @endif
            </a>

            <a href="{{ route('admin.chatbots.index') }}"
               class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium
                      {{ request()->routeIs('admin.chatbots.*') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-600 hover:bg-gray-50' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                </svg>
                Chatbotlar
            </a>
            <a href="{{ route('admin.notifications') }}"
               class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium
                      {{ request()->routeIs('admin.notifications*') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-600 hover:bg-gray-50' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
                Bildirimler
            </a>
            @if(auth()->user()?->is_admin)
            <a href="{{ route('superadmin.dashboard') }}"
               class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium
                      {{ request()->routeIs('superadmin.*') ? 'bg-red-50 text-red-700' : 'text-gray-600 hover:bg-gray-50' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
                Super Admin
            </a>
            @endif
        </nav>

        {{-- Sidebar alt: kullanıcı + availability --}}
        <div class="px-4 py-4 border-t border-gray-100">
            {{-- Availability toggle --}}
            <form method="POST" action="{{ route('admin.availability.toggle') }}" class="mb-3">
                @csrf
                <button type="submit"
                        class="w-full flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-medium transition
                               {{ auth()->user()?->is_available ? 'bg-green-50 text-green-700 hover:bg-green-100' : 'bg-gray-50 text-gray-500 hover:bg-gray-100' }}">
                    <span class="w-2 h-2 rounded-full {{ auth()->user()?->is_available ? 'bg-green-500' : 'bg-gray-400' }}"></span>
                    {{ auth()->user()?->is_available ? 'Çevrimiçi' : 'Çevrimdışı' }}
                    <span class="ml-auto text-gray-400">Değiştir</span>
                </button>
            </form>
            <div class="flex items-center justify-between px-1">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-gray-700 truncate">{{ auth()->user()?->name }}</p>
                    <p class="text-xs text-gray-400 truncate">{{ auth()->user()?->email }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="flex-shrink-0 ml-2">
                    @csrf
                    <button type="submit" class="text-xs text-gray-400 hover:text-red-500 transition">Çıkış</button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Main --}}
    <div class="flex-1 flex flex-col min-w-0">
        <header class="bg-white border-b border-gray-200 px-4 md:px-8 py-4 flex items-center justify-between">
            {{-- Mobil hamburger --}}
            <button class="md:hidden mr-3 text-gray-500 hover:text-gray-700" onclick="openSidebar()">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
            <h1 class="text-base md:text-lg font-semibold text-gray-800 truncate">@yield('title', 'Dashboard')</h1>
            <div class="flex items-center gap-3">
                @if(auth()->user()?->is_available)
                    <span class="hidden sm:inline-flex items-center gap-1.5 text-xs text-green-700 bg-green-50 px-2.5 py-1 rounded-full">
                        <span class="w-1.5 h-1.5 bg-green-500 rounded-full"></span> Çevrimiçi
                    </span>
                @endif
            </div>
        </header>

        <main class="flex-1 p-4 md:p-8 overflow-x-hidden">
            @if(session('success'))
                <div class="mb-6 bg-green-50 border border-green-200 text-green-700 rounded-lg px-4 py-3 text-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-6 bg-red-50 border border-red-200 text-red-700 rounded-lg px-4 py-3 text-sm">
                    {{ session('error') }}
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <script>
    function openSidebar()  { document.getElementById('sidebar').classList.add('open'); document.getElementById('sidebar-overlay').classList.add('open'); }
    function closeSidebar() { document.getElementById('sidebar').classList.remove('open'); document.getElementById('sidebar-overlay').classList.remove('open'); }
    </script>
</body>
</html>
