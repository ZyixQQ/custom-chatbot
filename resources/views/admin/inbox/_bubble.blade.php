@if($msg->role === 'user')
{{-- Ziyaretçi mesajı — sol --}}
<div class="flex justify-start">
    <div class="max-w-[70%] bg-gray-100 text-gray-800 rounded-2xl rounded-tl-sm px-4 py-2.5 text-sm shadow-sm">
        <p>{{ $msg->content }}</p>
        <p class="text-gray-400 text-xs mt-1">Ziyaretçi · {{ $msg->created_at->format('H:i') }}</p>
    </div>
</div>
@elseif($msg->role === 'bot')
{{-- Bot yanıtı — sağ --}}
<div class="flex justify-end">
    <div class="max-w-[70%] bg-violet-100 text-violet-900 rounded-2xl rounded-tr-sm px-4 py-2.5 text-sm shadow-sm">
        <p>{{ $msg->content }}</p>
        <p class="text-violet-400 text-xs mt-1 text-right">AI · {{ $msg->created_at->format('H:i') }}</p>
    </div>
</div>
@else
{{-- Temsilci yanıtı — sağ --}}
<div class="flex justify-end">
    <div class="max-w-[70%] bg-indigo-600 text-white rounded-2xl rounded-tr-sm px-4 py-2.5 text-sm shadow-sm">
        <p>{{ $msg->content }}</p>
        <p class="text-indigo-200 text-xs mt-1 text-right">Temsilci · {{ $msg->created_at->format('H:i') }}</p>
    </div>
</div>
@endif
