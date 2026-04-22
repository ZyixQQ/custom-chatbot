<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\WidgetController;
use App\Http\Controllers\Webhook\WhatsappController;
use App\Http\Controllers\Webhook\TelegramController;
use App\Http\Middleware\ChatbotCors;
use App\Http\Middleware\ValidateChatbotApiKey;

// ─── Webhook adaptörleri (CSRF muaf, Meta/Telegram imzası yeterli) ──────────
Route::post('/webhook/whatsapp/{chatbot_id}',    [WhatsappController::class, 'handle']);
Route::get('/webhook/whatsapp/{chatbot_id}',     [WhatsappController::class, 'verify']);
Route::post('/webhook/telegram/{chatbot_id}',    [TelegramController::class, 'handle']);


Route::middleware(ChatbotCors::class)->group(function () {

    // Widget — doğrudan serve (chatbot bulunamazsa JS 404 döner)
    Route::get('/chatbot/{api_key}/widget', [WidgetController::class, 'serve']);

    // API Key doğrulama + domain kontrolü middleware'i ile korunan rotalar
    Route::middleware(ValidateChatbotApiKey::class)->group(function () {

        Route::middleware('throttle:chat-api')->group(function () {
            Route::post('/chat/{api_key}/init',    [ChatController::class, 'init']);
            Route::post('/chat/{api_key}',         [ChatController::class, 'message']);
            Route::post('/chat/{api_key}/handoff', [ChatController::class, 'requestHandoff']);
        });

        Route::middleware('throttle:chat-poll')->group(function () {
            Route::get('/chat/{api_key}/poll', [ChatController::class, 'poll']);
        });

    });

});
