@extends('layouts.admin')

@section('title', $chatbot->name)

@section('content')

@if(empty($chatbot->allowed_domains))
<div class="mb-6 bg-yellow-50 border border-yellow-200 rounded-xl px-4 py-3 flex items-start gap-3">
    <svg class="w-5 h-5 text-yellow-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
    </svg>
    <div>
        <p class="text-sm font-medium text-yellow-800">Domain kısıtlaması tanımlı değil</p>
        <p class="text-xs text-yellow-700 mt-0.5">
            API key'iniz herhangi bir siteden kullanılabilir. Güvenlik için
            <a href="{{ route('admin.chatbots.settings.edit', $chatbot) }}" class="underline font-medium">Ayarlar</a>
            sayfasından izin verilen domainleri ekleyin.
        </p>
    </div>
</div>
@endif

<div class="flex items-center justify-between mb-6">
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.chatbots.index') }}" class="text-gray-400 hover:text-gray-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <h2 class="text-xl font-semibold text-gray-800">{{ $chatbot->name }}</h2>
        @include('admin.chatbots._mode_badge', ['mode' => $chatbot->mode])
    </div>
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.chatbots.edit', $chatbot) }}"
           class="text-sm font-medium text-gray-600 hover:text-gray-800 border border-gray-300 px-4 py-2 rounded-lg transition">
            Düzenle
        </a>
        <form method="POST" action="{{ route('admin.chatbots.destroy', $chatbot) }}"
              onsubmit="return confirm('Bu chatbotu silmek istediğinize emin misiniz?\n\nEmbed kodunu web sitenizden kaldırmayı unutmayın, aksi halde site hata verir.')">
            @csrf @method('DELETE')
            <button type="submit"
                    class="text-sm font-medium text-red-600 hover:text-red-800 border border-red-200 px-4 py-2 rounded-lg transition">
                Sil
            </button>
        </form>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

    {{-- Details --}}
    <div class="xl:col-span-2 space-y-6">

        <div class="bg-white rounded-xl shadow-sm p-6">
            <h3 class="text-sm font-semibold text-gray-600 uppercase tracking-wide mb-4">Bilgiler</h3>
            <dl class="grid grid-cols-2 gap-4">
                <div>
                    <dt class="text-xs text-gray-400">Durum</dt>
                    <dd class="mt-0.5">
                        @if($chatbot->is_active)
                            <span class="text-sm font-medium text-green-600">Aktif</span>
                        @else
                            <span class="text-sm font-medium text-gray-400">Pasif</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-400">Konuşma Sayısı</dt>
                    <dd class="mt-0.5 text-sm font-medium text-gray-800">{{ number_format($chatbot->conversations_count) }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-400">Widget Konumu</dt>
                    <dd class="mt-0.5 text-sm text-gray-800">{{ $chatbot->widget_position }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-400">Widget Rengi</dt>
                    <dd class="mt-0.5 flex items-center gap-2">
                        <span class="w-5 h-5 rounded-full border border-gray-200 inline-block"
                              style="background: {{ $chatbot->widget_color }}"></span>
                        <span class="text-sm text-gray-800">{{ $chatbot->widget_color }}</span>
                    </dd>
                </div>
                <div class="col-span-2">
                    <dt class="text-xs text-gray-400">Oluşturulma</dt>
                    <dd class="mt-0.5 text-sm text-gray-800">{{ $chatbot->created_at->format('d.m.Y H:i') }}</dd>
                </div>
            </dl>
        </div>

        {{-- Hızlı linkler --}}
        <div class="bg-white rounded-xl shadow-sm p-6">
            <h3 class="text-sm font-semibold text-gray-600 uppercase tracking-wide mb-4">Yönetim</h3>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('admin.chatbots.sources.index', $chatbot) }}"
                   class="text-sm font-medium text-indigo-600 hover:text-indigo-800 border border-indigo-200 px-4 py-2 rounded-lg transition">
                    Kaynaklar
                </a>
                <a href="{{ route('admin.chatbots.conversations.index', $chatbot) }}"
                   class="text-sm font-medium text-gray-600 hover:text-gray-800 border border-gray-200 px-4 py-2 rounded-lg transition">
                    Konuşmalar
                </a>
                @if($chatbot->isLiveEnabled())
                <a href="{{ route('admin.chatbots.inbox.index', $chatbot) }}"
                   class="text-sm font-medium text-orange-600 hover:text-orange-800 border border-orange-200 px-4 py-2 rounded-lg transition">
                    Gelen Kutusu
                </a>
                @endif
                <a href="{{ route('admin.chatbots.analytics', $chatbot) }}"
                   class="text-sm font-medium text-gray-600 hover:text-gray-800 border border-gray-200 px-4 py-2 rounded-lg transition">
                    Analitik
                </a>
                <a href="{{ route('admin.chatbots.test', $chatbot) }}"
                   class="text-sm font-medium text-green-600 hover:text-green-800 border border-green-200 px-4 py-2 rounded-lg transition">
                    Test Et
                </a>
                <a href="{{ route('admin.chatbots.settings.edit', $chatbot) }}"
                   class="text-sm font-medium text-gray-600 hover:text-gray-800 border border-gray-200 px-4 py-2 rounded-lg transition">
                    Ayarlar
                </a>
            </div>
        </div>

    </div>

    {{-- Embed kodu --}}
    <div class="bg-white rounded-xl shadow-sm p-6 h-fit">
        <h3 class="text-sm font-semibold text-gray-600 uppercase tracking-wide mb-4">Embed Kodu</h3>
        <p class="text-xs text-gray-400 mb-3">Bu kodu web sitenizin <code class="bg-gray-100 px-1 rounded">&lt;/body&gt;</code> etiketinden önce yapıştırın.</p>
        <textarea id="embed-code" readonly rows="3"
                  class="w-full font-mono text-xs bg-gray-50 border border-gray-200 rounded-lg p-3 resize-none focus:outline-none"
        >&lt;!-- Chatbot --&gt;
&lt;script src="{{ url('/api/chatbot/'.$chatbot->api_key.'/widget') }}?id={{ $chatbot->api_key }}"&gt;&lt;/script&gt;</textarea>
        <button onclick="copyEmbed()"
                class="mt-3 w-full text-sm font-medium bg-indigo-600 hover:bg-indigo-700 text-white py-2 rounded-lg transition"
                id="copy-btn">
            Kopyala
        </button>
        <div class="mt-4 pt-4 border-t border-gray-100">
            <p class="text-xs text-gray-400 mb-1">API Key</p>
            <p class="font-mono text-xs text-gray-600 break-all">{{ $chatbot->api_key }}</p>
        </div>
    </div>

</div>

<script>
function copyEmbed() {
    var ta  = document.getElementById('embed-code');
    var btn = document.getElementById('copy-btn');
    navigator.clipboard.writeText(ta.value).then(function () {
        btn.textContent = 'Kopyalandı!';
        setTimeout(function () { btn.textContent = 'Kopyala'; }, 2000);
    });
}
</script>

@endsection
