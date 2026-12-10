<?php

declare(strict_types=1);

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\LikeController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\PostController;
use Illuminate\Support\Facades\Route;

// Модуль auth
Route::prefix('auth')->middleware('throttle:api')->group(function (): void {
    Route::post('/token', [AuthController::class, 'token']);
    Route::post('/refresh', [AuthController::class, 'refresh']);
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('jwt.auth');
    Route::post('/register', [AuthController::class, 'register'])->withoutMiddleware('throttle:api');
});

// Модуль account
Route::prefix('account')->middleware('throttle:api')->group(function (): void {
    Route::get('/test_accounts', [AccountController::class, 'testAccounts']);

    Route::middleware('jwt.auth')->group(function (): void {
        Route::get('/me', [AccountController::class, 'me']);
        Route::patch('/me', [AccountController::class, 'updateMe']);
        Route::delete('/me', [AccountController::class, 'deleteMe']);
        Route::post('/upload_image', [AccountController::class, 'uploadImage']);
        Route::delete('/delete_image', [AccountController::class, 'deleteImage']);
        Route::get('/accounts', [AccountController::class, 'accounts']);

        Route::post('/subscribe/{account_id}', [AccountController::class, 'subscribe'])->whereNumber('account_id');
        Route::delete('/subscribe/{account_id}', [AccountController::class, 'unsubscribe'])->whereNumber('account_id');

        Route::get('/subscriptions/{account_id?}', [AccountController::class, 'subscriptions'])->whereNumber('account_id');
        Route::get('/subscribers/{account_id?}', [AccountController::class, 'subscribers'])->whereNumber('account_id');

        Route::get('/{account_id}', [AccountController::class, 'show'])->whereNumber('account_id');
    });
});

// Модуль post и like
Route::prefix('post')->middleware(['jwt.auth', 'throttle:api'])->group(function (): void {
    Route::post('/like/{post_id}', [LikeController::class, 'store'])->whereNumber('post_id');
    Route::delete('/like/{post_id}', [LikeController::class, 'destroy'])->whereNumber('post_id');

    Route::get('/', [PostController::class, 'index']);
    Route::post('/', [PostController::class, 'store']);
    Route::get('/my_subscriptions', [PostController::class, 'mySubscriptions']);

    Route::post('/upload_image/{post_id}', [PostController::class, 'uploadImage'])->whereNumber('post_id');
    Route::delete('/delete_image/{post_id}', [PostController::class, 'deleteImage'])->whereNumber('post_id');

    Route::get('/{post_id}', [PostController::class, 'show'])->whereNumber('post_id');
    Route::patch('/{post_id}', [PostController::class, 'update'])->whereNumber('post_id');
    Route::delete('/{post_id}', [PostController::class, 'destroy'])->whereNumber('post_id');
});

// Модуль comment
Route::prefix('comment')->middleware(['jwt.auth', 'throttle:api'])->group(function (): void {
    Route::post('/', [CommentController::class, 'store']);
    Route::get('/{comment_id}', [CommentController::class, 'show'])->whereNumber('comment_id');
    Route::patch('/{comment_id}', [CommentController::class, 'update'])->whereNumber('comment_id');
    Route::delete('/{comment_id}', [CommentController::class, 'destroy'])->whereNumber('comment_id');
});

// Модуль community
Route::prefix('community')->middleware(['jwt.auth', 'throttle:api'])->group(function (): void {
    Route::get('/', [CommunityController::class, 'index']);
    Route::post('/', [CommunityController::class, 'store']);

    Route::get('/subscribers/{community_id}', [CommunityController::class, 'subscribers'])->whereNumber('community_id');
    Route::post('/upload_image/{community_id}', [CommunityController::class, 'uploadImage'])->whereNumber('community_id');
    Route::delete('/delete_image/{community_id}', [CommunityController::class, 'deleteImage'])->whereNumber('community_id');

    Route::get('/{community_id}/posts', [CommunityController::class, 'posts'])->whereNumber('community_id');
    Route::post('/{community_id}/join', [CommunityController::class, 'join'])->whereNumber('community_id');
    Route::delete('/{community_id}/join', [CommunityController::class, 'leave'])->whereNumber('community_id');

    Route::get('/{community_id}', [CommunityController::class, 'show'])->whereNumber('community_id');
    Route::patch('/{community_id}', [CommunityController::class, 'update'])->whereNumber('community_id');
    Route::delete('/{community_id}', [CommunityController::class, 'destroy'])->whereNumber('community_id');
});

// Модуль chat
Route::prefix('chat')->middleware(['jwt.auth', 'throttle:api'])->group(function (): void {
    Route::get('/get_my_chats', [ChatController::class, 'myChats']);
    Route::post('/{user_id}', [ChatController::class, 'store'])->whereNumber('user_id');
    Route::get('/{chat_id}', [ChatController::class, 'show'])->whereNumber('chat_id');
});

// Модуль message
Route::prefix('message')->middleware(['jwt.auth', 'throttle:api'])->group(function (): void {
    Route::post('/send/{chat_id}', [MessageController::class, 'send'])->whereNumber('chat_id');
    Route::get('/{message_id}', [MessageController::class, 'show'])->whereNumber('message_id');
    Route::patch('/{message_id}', [MessageController::class, 'update'])->whereNumber('message_id');
    Route::delete('/{message_id}', [MessageController::class, 'destroy'])->whereNumber('message_id');
});
