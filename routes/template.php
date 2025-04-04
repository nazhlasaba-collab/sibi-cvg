<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\Reenactor\PersonController;
use App\Http\Controllers\Template\EventController;

Route::get('/companies', [CompanyController::class, 'index']);

Route::middleware(['auth:auth:sanctum', 'system'])->group(function () {

    Route::middleware(['role:analyst'])->group(function () {});

    Route::middleware(['role:admin'])->group(function () {
        //Routes Periods
        Route::get('/events', [EventController::class, 'index']);
        Route::get('/events/{event}', [EventController::class, 'show']);
        Route::post('/events', [EventController::class, 'store']);
        Route::put('/events/{event}', [EventController::class, 'update']);
        Route::put('/events/{event}/status_change', [EventController::class, 'status_change']);
        Route::put('/events/{event}/principal', [EventController::class, 'principal']);

        //Routes Blood Types
        Route::get('/people', [PersonController::class, 'index']);
        Route::get('/people/{person}', [PersonController::class, 'show']);
        Route::post('/people', [PersonController::class, 'store']);
        Route::put('/people/{person}', [PersonController::class, 'update']);
        Route::put('/people/{person}/status_change', [PersonController::class, 'status_change']);
    });
});
