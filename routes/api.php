<?php

use Illuminate\Support\Facades\Route;

// Use web middleware to enable session-based auth (Auth::id())
Route::prefix('/api/cart')->middleware(['web', \App\Modules\Cart\Http\Middleware\EnsureCartSession::class])->group(function () {
    Route::get('/', [\App\Modules\Cart\Http\Controllers\CartController::class, 'show']);
    Route::post('/add', [\App\Modules\Cart\Http\Controllers\CartController::class, 'add']);
    Route::post('/item/{itemId}/update', [\App\Modules\Cart\Http\Controllers\CartController::class, 'update']);
    Route::delete('/item/{itemId}', [\App\Modules\Cart\Http\Controllers\CartController::class, 'remove']);
    Route::post('/clear', [\App\Modules\Cart\Http\Controllers\CartController::class, 'clear']);
});
