<?php

use Illuminate\Support\Facades\Route;
use Modules\Identity\Http\V1\AuthController;

Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:30,1')->name('identity.login');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('me', [AuthController::class, 'me'])->name('identity.me');
    Route::patch('me', [AuthController::class, 'updateMe'])->name('identity.me.update');
    Route::post('auth/logout', [AuthController::class, 'logout'])->name('identity.logout');
});
