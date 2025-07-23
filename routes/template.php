<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\Template\PersonController;
use App\Http\Controllers\Template\EventController;

Route::get('/companies', [CompanyController::class, 'all_companies']);

Route::middleware(['auth:auth:sanctum', 'system'])->group(function () {

    Route::middleware(['role:analyst'])->group(function () {});

    Route::middleware(['role:admin'])->group(function () {
        //Routes Events
        Route::prefix('events')->group(function () {
            Route::get('/', [EventController::class, 'index']);
            Route::get('/{event}', [EventController::class, 'show']);
            Route::post('/', [EventController::class, 'store']);
            Route::put('/{event}', [EventController::class, 'update']);
            Route::put('/{event}/status_change', [EventController::class, 'status_change']);
            Route::put('/{event}/principal', [EventController::class, 'principal']);
        });

        //Routes People
        Route::prefix('people')->group(function () {
            Route::get('/', [PersonController::class, 'index']);
            Route::get('/{person}', [PersonController::class, 'show']);
            Route::post('/', [PersonController::class, 'store']);
            Route::put('/{person}', [PersonController::class, 'update']);
        });
    });
});
