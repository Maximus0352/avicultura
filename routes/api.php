<?php

use App\Http\Controllers\Api\BandeController;
use App\Http\Controllers\Api\IntrantController;
use App\Http\Controllers\Api\JetonController;
use App\Http\Controllers\Api\MortaliteController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/jetons', [JetonController::class, 'store'])->middleware('throttle:5,1');

    Route::middleware(['auth:sanctum', 'actif', 'role:responsable,agent', 'throttle:60,1'])->group(function () {
        Route::delete('/jetons', [JetonController::class, 'destroy']);
        Route::get('/bandes', [BandeController::class, 'index']);
        Route::get('/bandes/{bande}', [BandeController::class, 'show']);
        Route::get('/intrants', [IntrantController::class, 'index']);
        Route::post('/mortalites', [MortaliteController::class, 'store'])->middleware('exploitation.active');
    });
});