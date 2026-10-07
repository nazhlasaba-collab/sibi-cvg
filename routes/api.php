<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\RequestController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\ExpedientController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\InspectionController;
use App\Http\Controllers\GeoController;

// ============================
//  Auth
// ============================
Route::post('/sign_in', [AuthController::class, 'login']);

Route::middleware(['auth:sanctum', 'system'])->group(function () {
    Route::get('/is_authenticated', [AuthController::class, 'is_authenticated']);
    Route::post('/sign_out', [AuthController::class, 'logout']);
});

// ============================
//  Geography
// ============================
Route::middleware(['auth:sanctum', 'system'])->prefix('geo')->group(function () {
    Route::get('/states', [GeoController::class, 'states']);
    Route::get('/municipalities/{state}', [GeoController::class, 'municipalities']);
    Route::get('/parishes/{municipality}', [GeoController::class, 'parishes']);
    Route::get('/sectors/{parish}', [GeoController::class, 'sectors']);
    Route::get('/neighborhoods', [GeoController::class, 'neighborhoods']);
});

// ============================
//  SIBI
// ============================
Route::middleware(['auth:sanctum', 'system'])->prefix('sibi')->group(function () {

    // ---- REQUEST (Solicitud) ----
    Route::middleware('module:request.view')->group(function () {
        Route::get('/requests', [RequestController::class, 'index']);
        Route::get('/requests/{request_number}', [RequestController::class, 'show']);
    });
    Route::middleware('module:request.edit')->group(function () {
        Route::post('/requests', [RequestController::class, 'store']);
        Route::put('/requests/{request_number}', [RequestController::class, 'update']);
        Route::delete('/requests/{request_number}', [RequestController::class, 'destroy']);
    });

    // ---- PERSON (Solicitante) - requiere Request ----
    Route::middleware('module:person.view')->group(function () {
        Route::get('/persons', [PersonController::class, 'index']);
        Route::get('/requests/{request_number}/person', [PersonController::class, 'showByRequest']);
    });
    Route::middleware('module:person.edit')->group(function () {
        Route::post('/requests/{request_number}/person', [PersonController::class, 'storeForRequest']);
        Route::put('/requests/{request_number}/person', [PersonController::class, 'updateForRequest']);
        Route::post('/requests/{request_number}/person/legal-entity', [PersonController::class, 'storeLegalEntity']);
    });

    // ---- RECORD (Expediente) - requiere Request + Person ----

Route::middleware('module:record.view')->group(function () {
    Route::get('/requirements', [ExpedientController::class, 'indexRequirements']);
    Route::get('/expedients/{request_number}/missing', [ExpedientController::class, 'missing']);
    Route::get('/expedients/{request_number}/status', [ExpedientController::class, 'status']);
    Route::get('/expedients/{request_number}/debug', [ExpedientController::class, 'debug']);
});

Route::middleware('module:record.edit')->group(function () {
    Route::post('/expedients/{request_number}', [ExpedientController::class, 'store']);
    Route::put('/expedients/{request_number}/requirements', [ExpedientController::class, 'updateRequirements']);
    Route::post('/expedients/{request_number}/approve', [ExpedientController::class, 'approve']);
});
    // ---- DOCUMENT (Documentación) ----
    Route::middleware('module:document.view')->group(function () {
        Route::get('/requests/{request_number}/documents', [DocumentController::class, 'indexByRequest']);
        Route::get('/documents/{id}', [DocumentController::class, 'show']);
    });
    Route::middleware('module:document.edit')->group(function () {
        Route::post('/requests/{request_number}/documents', [DocumentController::class, 'storeForRequest']);
        Route::delete('/documents/{id}', [DocumentController::class, 'destroy']);
    });

    // ---- INSPECTION (Inspección) ----
    Route::middleware('module:inspection.view')->group(function () {
        Route::get('/requests/{request_number}/inspections', [InspectionController::class, 'indexByRequest']);
        Route::get('/inspections/{id}', [InspectionController::class, 'show']);
    });
    Route::middleware('module:inspection.edit')->group(function () {
        Route::post('/requests/{request_number}/inspections', [InspectionController::class, 'storeForRequest']);
        Route::put('/inspections/{id}', [InspectionController::class, 'update']);
        Route::delete('/inspections/{id}', [InspectionController::class, 'destroy']);
    });
});