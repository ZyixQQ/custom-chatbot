{{-- Shared form partial for create & edit --}}

<div class="space-y-6">

    {{-- Name + Language --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
    <div class="sm:col-span-2">
        <label class="block text-sm font-medium text-gray-700 mb-1">Ad <span class="text-red-500">*</span></label>
        <input type="text" name="name" value="{{ old('name', $chatbot->name ?? '') }}"
               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400"
               required>
        @error('name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Bot Dili <span class="text-red-500">*</span></label>
        <select name="language"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400">
            @foreach(['tr'=>'Türkçe','en'=>'English','de'=>'Deutsch','fr'=>'Français','es'=>'Español'] as $code => $label)
                <option value="{{ $code }}" {{ old('language', $chatbot->language ?? 'tr') === $code ? 'selected' : '' }}>
                    {{ $label }}
                </option>
            @endforeach
        </select>
    </div>
    </div>

    {{-- Mode --}}
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">Mod <span class="text-red-500">*</span></label>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3" id="mode-cards">
            @foreach([
                ['value'=>'ai',     'label'=>'AI Asistan',    'desc'=>'Yapay zeka otomatik yanıt verir',          'color'=>'indigo'],
                ['value'=>'live',   'label'=>'Canlı Destek',  'desc'=>'Siz admin panelden yanıtlarsınız',         'color'=>'orange'],
                ['value'=>'hybrid', 'label'=>'Hibrit',        'desc'=>'AI başlar, siz istediğinizde devralırsınız','color'=>'purple'],
            ] as $opt)
            <label class="relative cursor-pointer">
                <input type="radio" name="mode" value="{{ $opt['value'] }}"
                       class="peer sr-only"
                       {{ old('mode', $chatbot->mode ?? 'ai') === $opt['value'] ? 'checked' : '' }}>
                <div class="border-2 rounded-xl p-4 transition
                            peer-checked:border-{{ $opt['color'] }}-500 peer-checked:bg-{{ $opt['color'] }}-50
                            border-gray-200 hover:border-gray-300">
                    <p class="font-semibold text-sm text-gray-800">{{ $opt['label'] }}</p>
                    <p class="text-xs text-gray-500 mt-0.5">{{ $opt['desc'] }}</p>
                </div>
            </label>
            @endforeach
        </div>
        @error('mode') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
    </div>

    {{-- System Prompt (ai/hybrid only) --}}
    <div id="field-system-prompt">
        <label class="block text-sm font-medium text-gray-700 mb-1">Sistem Promptu</label>
        <textarea name="system_prompt" rows="4"
                  class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400"
                  placeholder="Chatbot'un nasıl davranacağını tanımlayın...">{{ old('system_prompt', $chatbot->system_prompt ?? '') }}</textarea>
        @error('system_prompt') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
    </div>

    {{-- Handoff trigger phrases (hybrid only) --}}
    <div id="field-handoff" class="hidden">
        <label class="block text-sm font-medium text-gray-700 mb-1">Temsilci Tetikleyici Kelimeler</label>
        <textarea name="handoff_trigger_phrases" rows="3"
                  class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400"
                  placeholder="Her satıra bir kelime/ifade: temsilci, insan, yardım istiyorum">{{ old('handoff_trigger_phrases', isset($chatbot) ? implode("\n", $chatbot->handoff_trigger_phrases ?? []) : '') }}</textarea>
        <p class="mt-1 text-xs text-gray-400">Ziyaretçi bu kelimeleri yazınca temsilciye otomatik bağlanır.</p>
        @error('handoff_trigger_phrases') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">

        {{-- Welcome message --}}
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Karşılama Mesajı <span class="text-red-500">*</span></label>
            <input type="text" name="welcome_message"
                   value="{{ old('welcome_message', $chatbot->welcome_message ?? 'Merhaba! Size nasıl yardımcı olabilirim?') }}"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400"
                   required>
        </div>

        {{-- Offline message --}}
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Çevrimdışı Mesajı <span class="text-red-500">*</span></label>
            <input type="text" name="offline_message"
                   value="{{ old('offline_message', $chatbot->offline_message ?? 'Şu an çevrimdışıyız, en kısa sürede dönüş yapacağız.') }}"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400"
                   required>
        </div>

        {{-- Widget title --}}
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Widget Başlığı <span class="text-red-500">*</span></label>
            <input type="text" name="widget_title"
                   value="{{ old('widget_title', $chatbot->widget_title ?? 'Asistan') }}"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400"
                   required>
        </div>

        {{-- Widget color --}}
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Widget Rengi <span class="text-red-500">*</span></label>
            <div class="flex items-center gap-3">
                <input type="color" name="widget_color"
                       value="{{ old('widget_color', $chatbot->widget_color ?? '#6366f1') }}"
                       class="h-10 w-16 border border-gray-300 rounded-lg cursor-pointer p-0.5">
                <span class="text-sm text-gray-500">Chatbot butonunun rengi</span>
            </div>
        </div>

        {{-- Widget position --}}
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Konum</label>
            <select name="widget_position"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400">
                <option value="bottom-right" {{ old('widget_position', $chatbot->widget_position ?? 'bottom-right') === 'bottom-right' ? 'selected' : '' }}>Sağ Alt</option>
                <option value="bottom-left"  {{ old('widget_position', $chatbot->widget_position ?? '') === 'bottom-left'  ? 'selected' : '' }}>Sol Alt</option>
            </select>
        </div>

        {{-- is_active --}}
        <div class="flex items-center gap-3 pt-6">
            <input type="checkbox" id="is_active" name="is_active" value="1"
                   class="w-4 h-4 text-indigo-600 rounded"
                   {{ old('is_active', $chatbot->is_active ?? true) ? 'checked' : '' }}>
            <label for="is_active" class="text-sm font-medium text-gray-700">Aktif</label>
        </div>

    </div>

    {{-- Allowed domains --}}
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">İzin Verilen Domainler</label>
        <textarea name="allowed_domains" rows="3"
                  class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400"
                  placeholder="example.com&#10;app.example.com">{{ old('allowed_domains', isset($chatbot) ? implode("\n", $chatbot->allowed_domains ?? []) : '') }}</textarea>
        <p class="mt-1 text-xs text-gray-400">Boş bırakılırsa tüm domainlerden erişime izin verilir.</p>
    </div>

    {{-- Widget görünümü --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Avatar URL <span class="text-gray-400 font-normal">(opsiyonel)</span></label>
            <input type="url" name="avatar_url" value="{{ old('avatar_url', $chatbot->avatar_url ?? '') }}"
                   placeholder="https://example.com/logo.png"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400">
            <p class="mt-1 text-xs text-gray-400">Widget başlığında gösterilecek logo/avatar.</p>
        </div>
        <div class="flex items-center gap-3 pt-6">
            <input type="checkbox" id="show_powered_by" name="show_powered_by" value="1"
                   class="w-4 h-4 text-indigo-600 rounded"
                   {{ old('show_powered_by', $chatbot->show_powered_by ?? true) ? 'checked' : '' }}>
            <label for="show_powered_by" class="text-sm font-medium text-gray-700">"Powered by" yazısını göster</label>
        </div>
    </div>

</div>

<script>
(function () {
    var radios  = document.querySelectorAll('input[name="mode"]');
    var spField = document.getElementById('field-system-prompt');
    var hfField = document.getElementById('field-handoff');

    function updateFields() {
        var mode = document.querySelector('input[name="mode"]:checked').value;
        spField.style.display = (mode === 'live')   ? 'none'  : 'block';
        hfField.style.display = (mode === 'hybrid') ? 'block' : 'none';
    }

    radios.forEach(function (r) { r.addEventListener('change', updateFields); });
    updateFields();
})();
</script>
