@extends('layouts.admin')

@section('title', 'Chatbot Düzenle: ' . $chatbot->name)

@section('content')

<div class="max-w-3xl">
    <div class="flex items-center gap-3 mb-6">
        <a href="{{ route('admin.chatbots.show', $chatbot) }}" class="text-gray-400 hover:text-gray-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <h2 class="text-xl font-semibold text-gray-800">Düzenle: {{ $chatbot->name }}</h2>
    </div>

    <div class="bg-white rounded-xl shadow-sm p-8">
        <form method="POST" action="{{ route('admin.chatbots.update', $chatbot) }}">
            @csrf @method('PUT')
            @include('admin.chatbots._form')
            <div class="mt-8 flex gap-3">
                <button type="submit"
                        class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-6 py-2.5 rounded-lg transition">
                    Kaydet
                </button>
                <a href="{{ route('admin.chatbots.show', $chatbot) }}"
                   class="text-sm font-medium text-gray-500 hover:text-gray-700 px-4 py-2.5">
                    İptal
                </a>
            </div>
        </form>
    </div>
</div>

@endsection
