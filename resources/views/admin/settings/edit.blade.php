@extends('layouts.admin')

@section('title', $chatbot->name . ' — Ayarlar')

@section('content')

<div class="max-w-3xl">

    <div class="flex items-center gap-3 mb-6">
        <a href="{{ route('admin.chatbots.show', $chatbot) }}" class="text-gray-400 hover:text-gray-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <h2 class="text-xl font-semibold text-gray-800">{{ $chatbot->name }} — Ayarlar</h2>
    </div>

    {{-- BÖLÜM 1: Bot Ayarları --}}
    <div class="bg-white rounded-xl shadow-sm p-8 mb-8">
        <h3 class="text-base font-semibold text-gray-700 mb-6 pb-3 border-b border-gray-100">Bot Ayarları</h3>

        <form method="POST" action="{{ route('admin.chatbots.settings.update', $chatbot) }}">
            @csrf @method('PUT')
            @include('admin.chatbots._form')
            <div class="mt-8">
                <button type="submit"
                        class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-6 py-2.5 rounded-lg transition">
                    Kaydet
                </button>
            </div>
        </form>
    </div>

    {{-- BÖLÜM 2: Widget Entegrasyon Kodu --}}
    <div class="bg-white rounded-xl shadow-sm p-8 mb-8">
        <h3 class="text-base font-semibold text-gray-700 mb-2">Web Sitenize Ekleyin</h3>
        <p class="text-sm text-gray-400 mb-4">
            Bu kodu web sitenizin <code class="bg-gray-100 px-1.5 py-0.5 rounded text-xs">&lt;/body&gt;</code> etiketinden önce yapıştırın.
        </p>

        <div class="relative">
            <textarea id="embed-code" readonly rows="3"
                      class="w-full font-mono text-xs bg-gray-50 border border-gray-200 rounded-lg p-4 resize-none focus:outline-none pr-24"
            >&lt;!-- Sanal Köprü Chatbot --&gt;
&lt;script src="{{ url('/api/chatbot/'.$chatbot->api_key.'/widget') }}?id={{ $chatbot->api_key }}"&gt;&lt;/script&gt;</textarea>
            <button onclick="copyEmbed()"
                    id="copy-btn"
                    class="absolute top-3 right-3 text-xs font-medium bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-1.5 rounded-md transition">
                Kopyala
            </button>
        </div>
    </div>

    {{-- BÖLÜM 3: API Bilgileri --}}
    <div class="bg-white rounded-xl shadow-sm p-8">
        <h3 class="text-base font-semibold text-gray-700 mb-4">API Bilgileri</h3>

        <div class="flex items-center justify-between bg-gray-50 border border-gray-200 rounded-lg px-4 py-3 mb-4">
            <div>
                <p class="text-xs text-gray-400 mb-1">API Key</p>
                <p id="api-key-display"
                   class="font-mono text-sm text-gray-700 {{ $showKey ?? false ? '' : 'blur-sm select-none' }}"
                   data-hidden="true">
                    {{ $chatbot->api_key }}
                </p>
            </div>
            <button onclick="toggleKey()"
                    id="toggle-key-btn"
                    class="text-xs font-medium text-gray-500 hover:text-gray-700 border border-gray-300 px-3 py-1.5 rounded-md transition ml-4 flex-shrink-0">
                Göster
            </button>
        </div>

        <button onclick="regenerateKey()"
                class="text-sm font-medium text-red-600 hover:text-red-800 border border-red-200 px-4 py-2 rounded-lg transition">
            API Key'i Yenile
        </button>
        <p class="text-xs text-gray-400 mt-2">
            Uyarı: Key yenilenince mevcut embed kodları çalışmaz, güncellemeniz gerekir.
        </p>
    </div>

</div>

<script>
var REGENERATE_URL = '{{ route('admin.chatbots.regenerate-key', $chatbot) }}';
var CSRF           = document.querySelector('meta[name="csrf-token"]').content;

function copyEmbed() {
    var ta  = document.getElementById('embed-code');
    var btn = document.getElementById('copy-btn');
    navigator.clipboard.writeText(ta.value).then(function () {
        btn.textContent = 'Kopyalandı!';
        setTimeout(function () { btn.textContent = 'Kopyala'; }, 2000);
    });
}

function toggleKey() {
    var el  = document.getElementById('api-key-display');
    var btn = document.getElementById('toggle-key-btn');
    var hidden = el.dataset.hidden === 'true';

    if (hidden) {
        el.classList.remove('blur-sm', 'select-none');
        btn.textContent    = 'Gizle';
        el.dataset.hidden  = 'false';
    } else {
        el.classList.add('blur-sm', 'select-none');
        btn.textContent    = 'Göster';
        el.dataset.hidden  = 'true';
    }
}

function regenerateKey() {
    if (! confirm('API Key yenilenecek. Mevcut embed kodları çalışmayı durduracak. Devam etmek istiyor musunuz?')) return;

    fetch(REGENERATE_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: '{}',
    })
    .then(function (r) { return r.json(); })
    .then(function (data) {
        var display = document.getElementById('api-key-display');
        display.textContent   = data.api_key;
        display.dataset.hidden = 'false';
        display.classList.remove('blur-sm', 'select-none');

        // Embed code alanını güncelle
        var embed = document.getElementById('embed-code');
        var base  = embed.value.match(/src="([^"]+\/widget)/)?.[1]?.replace(/\/[^/]+\/widget$/, '') ?? '';
        embed.value = '<!-- Sanal Köprü Chatbot -->\n<script src="' + base + '/' + data.api_key + '/widget?id=' + data.api_key + '"><\/script>';

        alert('API Key yenilendi. Embed kodunuzu güncellemeyi unutmayın.');
    })
    .catch(function () { alert('Bir hata oluştu.'); });
}
</script>

@endsection
