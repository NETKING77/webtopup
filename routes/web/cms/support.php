<?php

use App\Http\Controllers\Cms\Support\SupportChatController;
use Illuminate\Support\Facades\Route;

Route::group([
    'prefix' => 'support',
    'as' => 'support.',
], function () {
    Route::get('/chats', [SupportChatController::class, 'index'])->name('chats.index');
    Route::get('/chats/feed', [SupportChatController::class, 'feed'])->name('chats.feed');
    Route::put('/chats/templates', [SupportChatController::class, 'updateTemplates'])->name('chats.templates.update');
    Route::delete('/chats/history', [SupportChatController::class, 'purge'])->name('chats.purge');
    Route::get('/chats/{conversation}', [SupportChatController::class, 'show'])->name('chats.show');
    Route::post('/chats/{conversation}/reply', [SupportChatController::class, 'reply'])->name('chats.reply');
    Route::post('/chats/{conversation}/template-reply', [SupportChatController::class, 'sendTemplate'])->name('chats.template-reply');
    Route::patch('/chats/{conversation}/status', [SupportChatController::class, 'updateStatus'])->name('chats.status');
    Route::delete('/chats/{conversation}', [SupportChatController::class, 'destroy'])->name('chats.destroy');
});
