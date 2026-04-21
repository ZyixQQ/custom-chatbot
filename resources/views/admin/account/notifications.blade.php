@extends('layouts.admin')

@section('title', 'Bildirim Tercihleri')

@section('content')
<div class="max-w-lg">
    <h2 class="text-xl font-semibold text-gray-800 mb-6">Bildirim Tercihleri</h2>

    <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-6">
        <form method="PATCH" action="{{ route('admin.notifications.update') }}">
            @csrf

            <div class="space-y-4">
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" name="notify_new_conversation" value="1"
                           class="mt-0.5 w-4 h-4 text-indigo-600 rounded"
                           {{ auth()->user()->notify_new_conversation ? 'checked' : '' }}>
                    <div>
                        <p class="text-sm font-medium text-gray-800">Yeni konuşma bildirimi</p>
                        <p class="text-xs text-gray-400">Bir ziyaretçi yeni bir konuşma başlattığında e-posta al.</p>
                    </div>
                </label>

                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" name="notify_new_message" value="1"
                           class="mt-0.5 w-4 h-4 text-indigo-600 rounded"
                           {{ auth()->user()->notify_new_message ? 'checked' : '' }}>
                    <div>
                        <p class="text-sm font-medium text-gray-800">Yeni mesaj bildirimi</p>
                        <p class="text-xs text-gray-400">Ziyaretçi mesaj gönderdiğinde e-posta al.</p>
                    </div>
                </label>
            </div>

            <div class="pt-4 border-t border-gray-100 mt-6">
                <button type="submit"
                        class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-5 py-2 rounded-lg transition">
                    Kaydet
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
