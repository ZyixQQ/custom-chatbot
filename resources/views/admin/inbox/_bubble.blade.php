@if($msg->role === 'user')
<div class="flex justify-end">
    <div class="max-w-lg bg-indigo-600 text-white rounded-2xl rounded-br-sm px-4 py-2.5 text-sm">
        {{ $msg->content }}
        <p class="text-indigo-200 text-xs mt-1">{{ $msg->created_at->format('H:i') }}</p>
    </div>
</div>
@elseif($msg->role === 'bot')
<div class="flex justify-start">
    <div class="max-w-lg bg-gray-100 text-gray-800 rounded-2xl rounded-bl-sm px-4 py-2.5 text-sm">
        {{ $msg->content }}
        <p class="text-gray-400 text-xs mt-1">AI · {{ $msg->created_at->format('H:i') }}</p>
    </div>
</div>
@else
<div class="flex justify-start">
    <div class="max-w-lg bg-blue-100 text-blue-900 rounded-2xl rounded-bl-sm px-4 py-2.5 text-sm">
        <strong class="font-medium">Temsilci:</strong> {{ $msg->content }}
        <p class="text-blue-400 text-xs mt-1">{{ $msg->created_at->format('H:i') }}</p>
    </div>
</div>
@endif
