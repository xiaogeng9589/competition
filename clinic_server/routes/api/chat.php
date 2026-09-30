<?php

use App\Http\Controllers\Chat\ChatController;
use Illuminate\Support\Facades\Route;

// ==================== 实时聊天接口 ====================
Route::middleware(['auth:sanctum', 'workspace:clinic'])->group(function () {
    Route::prefix('chat')->group(function () {
        Route::get('/contacts', [ChatController::class, 'getContacts']);
        Route::get('/conversations', [ChatController::class, 'getConversations']);
        Route::get('/conversations/{id}/messages', [ChatController::class, 'getMessages']);
        Route::post('/messages', [ChatController::class, 'sendMessage']);
        Route::post('/messages/read', [ChatController::class, 'markAsRead']);
    });
});
