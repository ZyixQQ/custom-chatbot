<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\ChatbotController;
use App\Http\Controllers\Admin\ChatbotSourceController;
use App\Http\Controllers\Admin\ConversationController;
use App\Http\Controllers\Admin\InboxController;
use App\Http\Controllers\Admin\ChatbotSettingsController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\GlobalInboxController;
use App\Http\Controllers\Admin\SuperAdminController;
use App\Http\Controllers\Webhook\TelegramController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('admin.dashboard');
});

// Admin panel — auth zorunlu
Route::prefix('admin')->name('admin.')->middleware(['auth', 'verified'])->group(function () {

    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/inbox', [GlobalInboxController::class, 'index'])->name('inbox');

    Route::resource('chatbots', ChatbotController::class);

    Route::prefix('chatbots/{chatbot}')->name('chatbots.')->group(function () {

        Route::resource('sources', ChatbotSourceController::class)
            ->only(['index', 'create', 'store', 'destroy']);
        Route::post('sources/{source}/sync', [ChatbotSourceController::class, 'sync'])
            ->name('sources.sync');

        Route::get('conversations/export', [ConversationController::class, 'export'])->name('conversations.export');
        Route::resource('conversations', ConversationController::class)
            ->only(['index', 'show', 'destroy']);

        Route::prefix('inbox')->name('inbox.')->group(function () {
            Route::get('/',                          [InboxController::class, 'index'])->name('index');
            Route::get('/count',                     [InboxController::class, 'inboxCount'])->name('count');
            Route::get('/{conversation}',            [InboxController::class, 'show'])->name('show');
            Route::post('/{conversation}/reply',     [InboxController::class, 'reply'])->name('reply');
            Route::get('/{conversation}/messages',   [InboxController::class, 'messages'])->name('messages');
            Route::post('/{conversation}/take-over', [InboxController::class, 'takeOver'])->name('takeover');
            Route::post('/{conversation}/hand-back', [InboxController::class, 'handBack'])->name('handback');
            Route::post('/{conversation}/close',     [InboxController::class, 'close'])->name('close');
        });

        Route::get('settings',        [ChatbotSettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings',        [ChatbotSettingsController::class, 'update'])->name('settings.update');
        Route::post('regenerate-key', [ChatbotSettingsController::class, 'regenerateKey'])->name('regenerate-key');

        Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics');
        Route::get('test',      [ChatbotController::class, 'test'])->name('test');
        Route::post('telegram/register', [TelegramController::class, 'register'])->name('telegram.register');

    });

});

// Super Admin panel
Route::prefix('superadmin')->name('superadmin.')->middleware(['auth', 'verified', 'is_admin'])->group(function () {
    Route::get('/',                       [SuperAdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/users',                  [SuperAdminController::class, 'users'])->name('users');
    Route::get('/users/create',           [SuperAdminController::class, 'createUser'])->name('users.create');
    Route::post('/users',                 [SuperAdminController::class, 'storeUser'])->name('users.store');
    Route::get('/users/{user}/edit',      [SuperAdminController::class, 'editUser'])->name('users.edit');
    Route::put('/users/{user}',           [SuperAdminController::class, 'updateUser'])->name('users.update');
    Route::post('/users/{user}/suspend',  [SuperAdminController::class, 'suspend'])->name('users.suspend');
    Route::post('/users/{user}/plan',     [SuperAdminController::class, 'setPlan'])->name('users.plan');
    Route::post('/users/{user}/limits',   [SuperAdminController::class, 'setLimits'])->name('users.limits');
});

// Ajans durumu toggle
Route::middleware(['auth'])->post('/admin/availability', function () {
    $user = auth()->user();
    $user->update(['is_available' => ! $user->is_available]);
    return back()->with('success', $user->is_available ? 'Çevrimiçi durumuna geçildi.' : 'Çevrimdışı durumuna geçildi.');
})->name('admin.availability.toggle');

// Bildirim tercihleri
Route::middleware(['auth'])->group(function () {
    Route::get('/admin/notifications', fn () => view('admin.account.notifications'))->name('admin.notifications');
    Route::patch('/admin/notification-preferences', function (\Illuminate\Http\Request $request) {
        $request->user()->update([
            'notify_new_conversation' => $request->boolean('notify_new_conversation'),
            'notify_new_message'      => $request->boolean('notify_new_message'),
        ]);
        return back()->with('success', 'Bildirim tercihleri kaydedildi.');
    })->name('admin.notifications.update');
});

// Breeze profil rotaları
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
