<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RequestController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\FamilyController;
use App\Http\Controllers\AdjudicatorController;
use App\Http\Controllers\RelationshipController;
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

Route::middleware(['auth:sanctum', 'system', 'role:admin'])->group(function () {
    Route::post('/users', [UserController::class, 'store']);
});

// ============================
//  Geography
// ============================
Route::middleware(['auth:sanctum', 'system'])->prefix('geo')->group(function () {
    Route::get('/states', [GeoController::class, 'states']);
    Route::get('/municipalities/{state}', [GeoController::class, 'municipalities']);
    Route::get('/parishes/{municipality}', [GeoController::class, 'parishes']);
    Route::get('/sectors/{parish}', [GeoController::class, 'sectors']);
    Route::get('/sectors/{sector}/ctus', [GeoController::class, 'ctusBySector']);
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
    // Las solicitudes no se eliminan.
    Route::middleware('module:request.edit')->group(function () {
        Route::post('/requests', [RequestController::class, 'store']);
        Route::put('/requests/{request_number}', [RequestController::class, 'update']);
    });

    // ---- PERSON (Solicitante) ----
    Route::middleware('module:person.view')->group(function () {
        Route::get('/persons', [PersonController::class, 'index']);
        Route::get('/requests/{request_number}/person', [PersonController::class, 'showByRequest']);
    });
    Route::middleware('module:person.edit')->group(function () {
        Route::post('/persons', [PersonController::class, 'store']);
        Route::post('/requests/{request_number}/person', [PersonController::class, 'storeForRequest']);
        Route::put('/requests/{request_number}/person', [PersonController::class, 'updateForRequest']);
        Route::post('/requests/{request_number}/person/legal-entity', [PersonController::class, 'storeLegalEntity']);
    });

    // ---- FAMILY (Familiares del solicitante) ----
    Route::middleware('module:person.view')->group(function () {
        Route::get('/requests/{request_number}/families', [FamilyController::class, 'index']);
        Route::get('/relationships', [RelationshipController::class, 'index']);
    });
    Route::middleware('module:person.edit')->group(function () {
        Route::post('/requests/{request_number}/families', [FamilyController::class, 'store']);
        Route::put('/requests/{request_number}/families/{id}', [FamilyController::class, 'update']);
        Route::delete('/requests/{request_number}/families/{id}', [FamilyController::class, 'destroy']);
    });

    // ---- ADJUDICATOR (Adjudicatarios de la solicitud) ----
    Route::middleware('module:person.view')->group(function () {
        Route::get('/requests/{request_number}/adjudicators', [AdjudicatorController::class, 'index']);
    });
    Route::middleware('module:person.edit')->group(function () {
        Route::post('/requests/{request_number}/adjudicators', [AdjudicatorController::class, 'store']);
        Route::delete('/requests/{request_number}/adjudicators/{id}', [AdjudicatorController::class, 'destroy']);
    });

    // ---- RECORD (Expediente) ----
    // ⚠️ Antes de inspección: aquí se aprueba la solicitud (status_id = 2).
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

    // ---- INSPECTION (Inspección) ----
    // Ver: admin, real-property y technical.
    // Crear y editar (solo si está iniciada; culminada la sigue el admin): admin y technical.
    // Eliminar (solo si no está culminada): admin.
    Route::middleware('module:inspection.view')->group(function () {
        Route::get('/requests/{request_number}/inspections', [InspectionController::class, 'indexByRequest']);
        Route::get('/inspections/{id}',                      [InspectionController::class, 'show']);
    });

    Route::middleware('module:inspection.edit')->group(function () {
        Route::post('/requests/{request_number}/inspections', [InspectionController::class, 'storeForRequest']);

        Route::put('/inspections/{id}/basic-info',       [InspectionController::class, 'updateBasicInfo']);
        Route::put('/inspections/{id}/boundaries',       [InspectionController::class, 'updateBoundaries']);
        Route::put('/inspections/{id}/benefactions',     [InspectionController::class, 'updateBenefactions']);
        Route::put('/inspections/{id}/land-data',        [InspectionController::class, 'updateLandData']);
        Route::put('/inspections/{id}/operational-data', [InspectionController::class, 'updateOperationalData']);
        Route::put('/inspections/{id}/culminate',        [InspectionController::class, 'culminate']);
    });

    Route::middleware('module:inspection.delete')->group(function () {
        Route::delete('/inspections/{id}', [InspectionController::class, 'destroy']);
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

}); // ← cierre del 