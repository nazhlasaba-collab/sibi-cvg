<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PersonalController;
use App\Http\Controllers\ApiController;

Route::get('/prueba', [PersonalController::class, 'prueba']);

Route::get('/personas', [PersonalController::class, 'index']);
Route::post('/personas', [PersonalController::class, 'store']);
Route::get('/personas/{ci}', [PersonalController::class, 'show']);
Route::put('/personas/{ci}', [PersonalController::class, 'update']);
Route::delete('/personas/{ci}', [PersonalController::class, 'destroy']);
//Usuarios
Route::post('/users', [ApiController::class, 'store']);