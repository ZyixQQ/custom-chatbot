<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\ChatbotController;
use App\Http\Controllers\Admin\ChatbotSourceController;
use App\Http\Controllers\Admin\ConversationController;
use App\Http\Controllers\Admin\InboxController;
use App\Http\Controllers\Admin\ChatbotSettingsController;
use App\Http\Controllers\Admin\AnalyticsController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('admin.dashboard');
});

// Admin panel — auth zorunlu
Route::prefix('admin')->name('admin.')->middleware(['auth', 'verified'])->group(function () {

    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::resource('chatbots', ChatbotController::class);

    Route::prefix('chatbots/{chatbot}')->name('chatbots.')->group(function () {

        Route::resource('sources', ChatbotSourceController::class)
            ->only(['index', 'create', 'store', 'destroy']);
        Route::post('sources/{source}/sync', [ChatbotSourceController::class, 'sync'])
            ->name('sources.sync');

        Route::resource('conversations', ConversationController::class)
            ->only(['index', 'show', 'destroy']);

        Route::prefix('inbox')->name('inbox.')->group(function () {
            Route::get('/',                          [InboxController::class, 'index'])->name('index');
            Route::get('/count',                     [InboxController::class, 'inboxCount'])->name('count');
            Route::get('/{conversation}',            [InboxController::class, 'show'])->name('show');
            Route::post('/{conversation}/reply',     [InboxController::class, 'reply'])->name('reply');
            Route::get('/{conversation}/messages',   [InboxController::class, 'messages'])->name('messages');
            Route::post('/{conversation}/take-over', [InboxController::class, 'takeOver'])->name('takeover');
            Route::post('/{conversation}/close',     [InboxController::class, 'close'])->name('close');
        });

        Route::get('settings',        [ChatbotSettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings',        [ChatbotSettingsController::class, 'update'])->name('settings.update');
        Route::post('regenerate-key', [ChatbotSettingsController::class, 'regenerateKey'])->name('regenerate-key');

        Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics');

    });

});

// Breeze profil rotaları
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
