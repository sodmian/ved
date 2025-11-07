<?php

declare(strict_types=1);

use App\Chat\Presentation\HTTP\Controllers\MessageController;
use App\Chat\Presentation\HTTP\Controllers\RoomController;
use Illuminate\Support\Facades\Route;

Route::prefix('chat')->group(function () {
    Route::post('/messages', [MessageController::class, 'create'])
        ->name('chat.messages.create');

    Route::get('/rooms/{room_id}/messages/all', [MessageController::class, 'getAllMessagesByRoom'])
        ->name('chat.messages.all-by-room');

    Route::get('/rooms', [RoomController::class, 'getRooms'])
        ->name('chat.rooms.get-all-rooms');

    Route::get('/rooms/{room_id}', [RoomController::class, 'getRoom'])
        ->name('chat.rooms.get-room');

    Route::patch('/rooms/{room_id}/activity', [RoomController::class, 'updateVisitedAt'])
        ->name('chat.rooms.update-visited-at');

    Route::patch('/messages/{message_id}/pin', [MessageController::class, 'pin'])
        ->name('chat.message.pin');

    Route::get('/rooms/{room_id}/messages/unseen', [MessageController::class, 'getUnseenMessages'])
        ->name('chat.message.unseen-messages');
});
