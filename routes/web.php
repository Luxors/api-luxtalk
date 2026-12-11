<?php

declare(strict_types=1);

use App\Http\Controllers\DocsController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/api/luxtalk/docs'));
Route::prefix('api/luxtalk')->group(function (): void {
    Route::get('/docs', [DocsController::class, 'swagger']);
    Route::get('/redoc', [DocsController::class, 'redoc']);
    Route::get('/openapi.json', [DocsController::class, 'openApi']);
});
