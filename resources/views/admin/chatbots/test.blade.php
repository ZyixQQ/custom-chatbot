@extends('layouts.admin')

@section('title', $chatbot->name . ' — Test')

@section('content')

<div class="flex items-center gap-3 mb-6">
    <a href="{{ route('admin.chatbots.show', $chatbot) }}" class="text-gray-400 hover:text-gray-600">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
    </a>
    <h2 class="text-xl font-semibold text-gray-800">{{ $chatbot->name }} — Bot Testi</h2>
    @include('admin.chatbots._mode_badge', ['mode' => $chatbot->mode])
</div>

<div class="grid grid-cols-1 xl:grid-cols-2 gap-8">

    <div class="bg-white rounded-xl shadow-sm p-6">
        <h3 class="text-sm font-semibold text-gray-600 uppercase tracking-wide mb-3">Nasıl test edilir?</h3>
        <ul class="space-y-3 text-sm text-gray-600">
            <li class="flex items-start gap-2">
                <span class="w-5 h-5 bg-indigo-100 text-indigo-700 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0 mt-0.5">1</span>
                Sağdaki widget'a tıklayarak sohbeti açın.
            </li>
            <li class="flex items-start gap-2">
                <span class="w-5 h-5 bg-indigo-100 text-indigo-700 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0 mt-0.5">2</span>
                Ziyaretçi gibi mesaj gönderin, botun yanıtını görün.
            </li>
            <li class="flex items-start gap-2">
                <span class="w-5 h-5 bg-indigo-100 text-indigo-700 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0 mt-0.5">3</span>
                @if($chatbot->mode === 'live')
                    <span><strong>Live mod:</strong> Yanıt bekleniyor durumu göreceksiniz. Konuşmayı
                    <a href="{{ route('admin.chatbots.inbox.index', $chatbot) }}" class="text-indigo-600 underline">Gelen Kutusu</a>'ndan yanıtlayabilirsiniz.</span>
                @elseif($chatbot->mode === 'hybrid')
                    <span><strong>Hybrid mod:</strong> AI yanıtlar. "Temsilci ile konuş" butonuna basarak handoff akışını test edebilirsiniz.</span>
                @else
                    <span><strong>AI mod:</strong> Her mesaja AI yanıt verecek. Kaynaklar eklendiyse RAG ile bilgi çekecek.</span>
                @endif
            </li>
            @if($chatbot->isAiEnabled())
            <li class="flex items-start gap-2">
                <span class="w-5 h-5 bg-indigo-100 text-indigo-700 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0 mt-0.5">4</span>
                Kaynakları test etmek için: kaynaklardaki konuya dair soru sorun, botun cevabın içeriğini kullanıp kullanmadığını gözlemleyin.
            </li>
            @endif
        </ul>

        <div class="mt-6 pt-6 border-t border-gray-100">
            <p class="text-xs text-gray-400 mb-2">Hızlı Erişim</p>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.chatbots.sources.index', $chatbot) }}"
                   class="text-xs text-indigo-600 border border-indigo-200 px-3 py-1.5 rounded-lg hover:bg-indigo-50">
                    Kaynakları Yönet
                </a>
                <a href="{{ route('admin.chatbots.conversations.index', $chatbot) }}"
                   class="text-xs text-gray-600 border border-gray-200 px-3 py-1.5 rounded-lg hover:bg-gray-50">
                    Konuşma Geçmişi
                </a>
                <a href="{{ route('admin.chatbots.settings.edit', $chatbot) }}"
                   class="text-xs text-gray-600 border border-gray-200 px-3 py-1.5 rounded-lg hover:bg-gray-50">
                    Ayarlar
                </a>
            </div>
        </div>
    </div>

    <div class="bg-gray-50 rounded-xl shadow-sm p-6 flex flex-col items-center justify-center min-h-96">
        <p class="text-sm text-gray-500 mb-4">Widget sağ altta görünecek — aşağıdaki butona tıklayın</p>
        <div class="w-full h-96 relative rounded-lg overflow-hidden border border-gray-200 bg-white">
            <div class="absolute inset-0 flex items-center justify-center text-gray-300">
                <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                </svg>
            </div>
        </div>
    </div>

</div>

{{-- Widget embed --}}
<script src="{{ url('/api/chatbot/'.$chatbot->api_key.'/widget') }}?id={{ $chatbot->api_key }}"></script>

@endsection
