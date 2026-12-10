<?php

use App\Http\Api\AppController;
use App\Http\Api\LessonsController;
use Illuminate\Support\Facades\Route;

// Mounted under api/v1 with the tenant, locale and timezone middleware (AppServiceProvider).
Route::get('branding', [AppController::class, 'branding'])->name('app.branding');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('family/learners', [AppController::class, 'learners'])->name('family.learners');
    Route::get('family/lessons', [LessonsController::class, 'family'])->middleware('throttle:60,1')->name('family.lessons');
    Route::get('teacher/lessons', [LessonsController::class, 'teacher'])->middleware('throttle:60,1')->name('teacher.lessons');
    Route::get('realtime', [AppController::class, 'realtime'])->name('app.realtime');
    Route::post('realtime/auth', [AppController::class, 'realtimeAuth'])->middleware('throttle:60,1')->name('app.realtime.auth');
});
