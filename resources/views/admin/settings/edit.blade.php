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

    {{-- BÖLÜM 3: Kanallar --}}
    @php $canWa = in_array('whatsapp', $allowedChannels); $canTg = in_array('telegram', $allowedChannels); @endphp
    <div class="bg-white rounded-xl shadow-sm p-8 mb-8">
        <h3 class="text-base font-semibold text-gray-700 mb-1">Kanallar</h3>
        <p class="text-sm text-gray-400 mb-6">
            Aynı bot ve bilgi tabanını farklı kanallardan yayınlayın. Her kanal bağımsız olarak aktif edilir.
        </p>

        <form method="POST" action="{{ route('admin.chatbots.settings.update', $chatbot) }}" class="space-y-8">
            @csrf @method('PUT')

            {{-- WhatsApp --}}
            <div class="border {{ $canWa ? 'border-gray-200' : 'border-gray-100 opacity-60' }} rounded-xl p-6 relative">
                <div class="flex items-center gap-3 mb-5">
                    <span class="flex items-center justify-center w-9 h-9 rounded-lg bg-green-50">
                        <svg class="w-5 h-5 text-green-600" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>
                        </svg>
                    </span>
                    <div class="flex-1">
                        <p class="font-medium text-gray-800 text-sm">WhatsApp Business</p>
                        <p class="text-xs text-gray-400">Meta Cloud API</p>
                    </div>
                    @if(!$canWa)
                    <span class="ml-auto text-xs font-medium text-amber-600 bg-amber-50 border border-amber-200 px-2.5 py-1 rounded-full flex items-center gap-1">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m0 0v2m0-2h2m-2 0H10m2-6V7m0 0a2 2 0 100-4 2 2 0 000 4z"/></svg>
                        Pro plan gerekli
                    </span>
                    @endif
                </div>
                @if(!$canWa)
                <p class="text-sm text-gray-400 mt-1">Bu kanalı kullanmak için planınızı yükseltmeniz gerekiyor.</p>
                @else
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Phone Number ID</label>
                        <input type="text" name="wa_phone_number_id" value="{{ old('wa_phone_number_id', $chatbot->wa_phone_number_id) }}"
                               placeholder="1234567890123456"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400 font-mono">
                        <p class="text-xs text-gray-400 mt-1">Meta Developer Console → WhatsApp → API Setup'tan alın.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Access Token</label>
                        <input type="password" name="wa_access_token" value="{{ old('wa_access_token', $chatbot->wa_access_token) }}"
                               placeholder="EAAxxxxx..."
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Verify Token <span class="text-gray-400 font-normal">(kendiniz belirleyin)</span></label>
                        <input type="text" name="wa_verify_token" value="{{ old('wa_verify_token', $chatbot->wa_verify_token) }}"
                               placeholder="gizli_dogrulama_kodu"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400 font-mono">
                    </div>
                    @if($chatbot->wa_phone_number_id)
                    <div class="bg-gray-50 rounded-lg px-4 py-3 text-xs text-gray-500">
                        <p class="font-medium text-gray-700 mb-1">Meta'ya girilecek Webhook URL:</p>
                        <code class="font-mono break-all">{{ url('/api/webhook/whatsapp/' . $chatbot->id) }}</code>
                    </div>
                    @endif
                </div>
                @endif
            </div>

            {{-- Telegram --}}
            <div class="border {{ $canTg ? 'border-gray-200' : 'border-gray-100 opacity-60' }} rounded-xl p-6 relative">
                <div class="flex items-center gap-3 mb-5">
                    <span class="flex items-center justify-center w-9 h-9 rounded-lg bg-blue-50">
                        <svg class="w-5 h-5 text-blue-500" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/>
                        </svg>
                    </span>
                    <div class="flex-1">
                        <p class="font-medium text-gray-800 text-sm">Telegram Bot</p>
                        <p class="text-xs text-gray-400">@BotFather ile bot oluşturun</p>
                    </div>
                    @if(!$canTg)
                    <span class="ml-auto text-xs font-medium text-amber-600 bg-amber-50 border border-amber-200 px-2.5 py-1 rounded-full flex items-center gap-1">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m0 0v2m0-2h2m-2 0H10m2-6V7m0 0a2 2 0 100-4 2 2 0 000 4z"/></svg>
                        Starter plan gerekli
                    </span>
                    @endif
                </div>
                @if(!$canTg)
                <p class="text-sm text-gray-400 mt-1">Bu kanalı kullanmak için planınızı yükseltmeniz gerekiyor.</p>
                @else
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Bot Token</label>
                        <input type="password" name="tg_bot_token" value="{{ old('tg_bot_token', $chatbot->tg_bot_token) }}"
                               placeholder="123456:ABCdefGHI..."
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400 font-mono">
                        <p class="text-xs text-gray-400 mt-1">Telegram'da @BotFather'a /newbot göndererek alın.</p>
                    </div>
                    @if($chatbot->tg_bot_token)
                    <div class="flex items-center gap-3">
                        <button type="button" onclick="registerTelegram()"
                                class="text-sm font-medium text-blue-600 hover:text-blue-800 border border-blue-200 px-4 py-2 rounded-lg transition">
                            Webhook'u Kaydet
                        </button>
                        <span id="tg-status" class="text-xs text-gray-400"></span>
                    </div>
                    @endif
                </div>
                @endif
            </div>

            <button type="submit"
                    class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-6 py-2.5 rounded-lg transition">
                Kanalları Kaydet
            </button>
        </form>
    </div>

    {{-- BÖLÜM 4: API Bilgileri --}}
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
var REGENERATE_URL    = '{{ route('admin.chatbots.regenerate-key', $chatbot) }}';
var TG_REGISTER_URL   = '{{ url('admin/chatbots/' . $chatbot->id . '/telegram/register') }}';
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

function registerTelegram() {
    var status = document.getElementById('tg-status');
    status.textContent = 'Kaydediliyor...';
    fetch(TG_REGISTER_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: '{}',
    })
    .then(function (r) { return r.json(); })
    .then(function (data) {
        status.textContent = data.success ? '✓ Webhook kaydedildi' : '✗ Hata: ' + data.error;
    })
    .catch(function () { status.textContent = '✗ Bağlantı hatası'; });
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
