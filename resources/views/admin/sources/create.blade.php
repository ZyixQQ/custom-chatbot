@extends('layouts.admin')

@section('title', $chatbot->name . ' — Kaynak Ekle')

@section('content')

<div class="max-w-2xl">
    <div class="flex items-center gap-3 mb-6">
        <a href="{{ route('admin.chatbots.sources.index', $chatbot) }}" class="text-gray-400 hover:text-gray-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <h2 class="text-xl font-semibold text-gray-800">Kaynak Ekle</h2>
    </div>

    <div class="bg-white rounded-xl shadow-sm p-8">
        <form method="POST"
              action="{{ route('admin.chatbots.sources.store', $chatbot) }}"
              enctype="multipart/form-data">
            @csrf

            {{-- Title --}}
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Başlık <span class="text-red-500">*</span>
                </label>
                <input type="text" name="title" value="{{ old('title') }}" required
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400">
                @error('title') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            {{-- Type selector --}}
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Tür <span class="text-red-500">*</span>
                </label>
                <div class="grid grid-cols-3 gap-3">
                    @foreach([
                        ['url',  'URL',   'Web sayfasından içerik çek'],
                        ['pdf',  'PDF',   'PDF dosyası yükle'],
                        ['text', 'Metin', 'Doğrudan metin gir'],
                    ] as [$val, $lbl, $desc])
                    <label class="cursor-pointer">
                        <input type="radio" name="type" value="{{ $val }}"
                               class="peer sr-only"
                               {{ old('type', 'url') === $val ? 'checked' : '' }}>
                        <div class="border-2 rounded-xl p-3 text-center transition
                                    peer-checked:border-indigo-500 peer-checked:bg-indigo-50
                                    border-gray-200 hover:border-gray-300">
                            <p class="font-semibold text-sm text-gray-800">{{ $lbl }}</p>
                            <p class="text-xs text-gray-400 mt-0.5">{{ $desc }}</p>
                        </div>
                    </label>
                    @endforeach
                </div>
                @error('type') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            {{-- URL field --}}
            <div id="field-url" class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    URL <span class="text-red-500">*</span>
                </label>
                <input type="url" name="source_url" value="{{ old('source_url') }}"
                       placeholder="https://example.com/sayfa"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400">
                @error('source_url') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror

                <div class="mt-3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Otomatik Yenileme</label>
                    <select name="refresh_hours"
                            class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-400">
                        <option value="">Yenileme yok</option>
                        <option value="6"   {{ old('refresh_hours') == '6'   ? 'selected' : '' }}>Her 6 saatte bir</option>
                        <option value="12"  {{ old('refresh_hours') == '12'  ? 'selected' : '' }}>Her 12 saatte bir</option>
                        <option value="24"  {{ old('refresh_hours') == '24'  ? 'selected' : '' }}>Her gün</option>
                        <option value="168" {{ old('refresh_hours') == '168' ? 'selected' : '' }}>Her hafta</option>
                    </select>
                </div>
            </div>

            {{-- PDF field --}}
            <div id="field-pdf" class="mb-6 hidden">
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    PDF Dosyası <span class="text-red-500">*</span>
                </label>
                <input type="file" name="pdf_file" accept=".pdf"
                       class="w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-4
                              file:rounded-lg file:border-0 file:text-sm file:font-medium
                              file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                <p class="mt-1 text-xs text-gray-400">Maksimum 10 MB</p>
                @error('pdf_file') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            {{-- Text field --}}
            <div id="field-text" class="mb-6 hidden">
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    İçerik <span class="text-red-500">*</span>
                </label>
                <textarea name="content" rows="8"
                          placeholder="Chatbot'un bilmesini istediğiniz içeriği buraya girin (en az 50 karakter)..."
                          class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400">{{ old('content') }}</textarea>
                @error('content') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div class="flex gap-3">
                <button type="submit"
                        class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-6 py-2.5 rounded-lg transition">
                    Ekle ve İşleme Al
                </button>
                <a href="{{ route('admin.chatbots.sources.index', $chatbot) }}"
                   class="text-sm font-medium text-gray-500 hover:text-gray-700 px-4 py-2.5">
                    İptal
                </a>
            </div>

        </form>
    </div>
</div>

<script>
(function () {
    var radios   = document.querySelectorAll('input[name="type"]');
    var fields   = { url: 'field-url', pdf: 'field-pdf', text: 'field-text' };

    function update() {
        var val = document.querySelector('input[name="type"]:checked').value;
        Object.keys(fields).forEach(function (k) {
            document.getElementById(fields[k]).style.display = k === val ? 'block' : 'none';
        });
    }

    radios.forEach(function (r) { r.addEventListener('change', update); });
    update();
})();
</script>

@endsection
