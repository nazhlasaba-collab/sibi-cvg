<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\AdjudicatorController;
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

    // ---- APPLICATION----
    Route::middleware('module:request.view')->group(function () {
        Route::get('/application', [ApplicationController::class, 'index']);
        Route::get('/application/{id}', [ApplicationController::class, 'show']);
    });
    
    Route::middleware('module:request.edit')->group(function () {
        Route::post('/application', [ApplicationController::class, 'store']);
        Route::put('/application/{id}', [ApplicationController::class, 'update']);
    });

    // ---- PERSON  ----
    Route::middleware('module:person.view')->group(function () {
        Route::get('/persons', [PersonController::class, 'index']);
        Route::get('/application/{id}/person', [PersonController::class, 'showByRequest']);
    });
    Route::middleware('module:person.edit')->group(function () {
        Route::post('/persons', [PersonController::class, 'store']);
        Route::post('/application/{id}/person', [PersonController::class, 'storeForRequest']);
        Route::put('/application/{id}/person', [PersonController::class, 'updateForRequest']);
        Route::post('/application/{id}/person/legal-entity', [PersonController::class, 'storeLegalEntity']);
    });

    // ---- ADJUDICATOR  ----
    Route::middleware('module:person.view')->group(function () {
        
        Route::get('/application/{id}/adjudicators', [AdjudicatorController::class, 'index']);
    });
    Route::middleware('module:person.edit')->group(function () {
        Route::post('/application/{id}/adjudicators', [AdjudicatorController::class, 'store']);
        Route::put('/application/{id}/adjudicators/{adjudicator}', [AdjudicatorController::class, 'update']);
        Route::delete('/application/{id}/adjudicators/{adjudicator}', [AdjudicatorController::class, 'destroy']);
    });

    // ---- RECORD ----
    
    Route::middleware('module:record.view')->group(function () {
        Route::get('/requirements', [ExpedientController::class, 'indexRequirements']);
        Route::get('/expedients/{id}/missing', [ExpedientController::class, 'missing']);
        Route::get('/expedients/{id}/status', [ExpedientController::class, 'status']);
        Route::get('/expedients/{id}/debug', [ExpedientController::class, 'debug']);
    });
    Route::middleware('module:record.edit')->group(function () {
        Route::post('/expedients/{id}', [ExpedientController::class, 'store']);
        Route::put('/expedients/{id}/requirements', [ExpedientController::class, 'updateRequirements']);
        Route::post('/expedients/{id}/approve', [ExpedientController::class, 'approve']);
    });

   
    Route::middleware('module:inspection.view')->group(function () {
        Route::get('/application/{id}/inspections', [InspectionController::class, 'indexByRequest']);
        Route::get('/inspections/{id}',                      [InspectionController::class, 'show']);
    });

    Route::middleware('module:inspection.edit')->group(function () {
        Route::post('/application/{id}/inspections', [InspectionController::class, 'storeForRequest']);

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

    // ---- DOCUMENT---
    Route::middleware('module:document.view')->group(function () {
        Route::get('/application/{id}/documents', [DocumentController::class, 'indexByRequest']);
        Route::get('/documents/{id}', [DocumentController::class, 'show']);
    });
    Route::middleware('module:document.edit')->group(function () {
        Route::post('/application/{id}/documents', [DocumentController::class, 'storeForRequest']);
        Route::delete('/documents/{id}', [DocumentController::class, 'destroy']);
    });

}); 