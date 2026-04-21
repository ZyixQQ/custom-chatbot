<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\WidgetController;
use App\Http\Middleware\ChatbotCors;

Route::middleware(ChatbotCors::class)->group(function () {
    Route::post('/chat/{api_key}/init',     [ChatController::class, 'init']);
    Route::post('/chat/{api_key}',          [ChatController::class, 'message']);
    Route::get('/chat/{api_key}/poll',      [ChatController::class, 'poll']);
    Route::post('/chat/{api_key}/handoff',  [ChatController::class, 'requestHandoff']);
    Route::get('/chatbot/{api_key}/widget', [WidgetController::class, 'serve']);
});
