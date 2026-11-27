<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\ApplicantController;
use App\Http\Controllers\AdjudicatorController;
use App\Http\Controllers\ExpedientController;
use App\Http\Controllers\DocumentationController;
use App\Http\Controllers\InspectionController;
use App\Http\Controllers\CtuController;
use App\Http\Controllers\RequirementController;
use App\Http\Controllers\AuthorityController;
use App\Http\Controllers\LegalTraditionController;
use App\Http\Controllers\CadastralCodeController;
use App\Http\Controllers\DocumentFormatController;
use App\Http\Controllers\StatusController;
use App\Http\Controllers\OperationalStaffController;

// ============================
//  Auth
// ============================

Route::post('/sign_in', [AuthController::class, 'login']);

Route::middleware(['auth:sanctum', 'system'])->group(function () {

    Route::get('/is_authenticated', [AuthController::class, 'is_authenticated']);
    Route::post('/sign_out', [AuthController::class, 'logout']);

    Route::middleware(['role:admin'])->group(function () {
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::get('/users/{id}', [UserController::class, 'show']);
        Route::put('/users/{id}', [UserController::class, 'update']);
        Route::patch('/users/{id}/status', [UserController::class, 'updateStatus']);

        Route::get('/ctus', [CtuController::class, 'index']);
        Route::post('/ctus', [CtuController::class, 'store']);
        Route::get('/ctus/{id}/sectors', [CtuController::class, 'sectors']);
        Route::post('/ctus/{id}/sectors', [CtuController::class, 'storeSector']);
        Route::put('/ctus/{id}/sectors/{sector}', [CtuController::class, 'updateSector']);
        Route::get('/ctus/{id}', [CtuController::class, 'show']);
        Route::put('/ctus/{id}', [CtuController::class, 'update']);

        Route::get('/requirements/manage', [RequirementController::class, 'index']);
        Route::post('/requirements', [RequirementController::class, 'store']);
        Route::get('/requirements/{id}', [RequirementController::class, 'show']);
        Route::put('/requirements/{id}', [RequirementController::class, 'update']);
        Route::patch('/requirements/{id}/status', [RequirementController::class, 'updateStatus']);

        Route::get('/authorities', [AuthorityController::class, 'index']);
        Route::post('/authorities', [AuthorityController::class, 'store']);
        Route::get('/authorities/{id}', [AuthorityController::class, 'show']);
        Route::put('/authorities/{id}', [AuthorityController::class, 'update']);

        Route::patch('/authorities/{id}/status', [AuthorityController::class, 'updateStatus']);
        Route::get('/legal-traditions', [LegalTraditionController::class, 'index']);
        Route::post('/legal-traditions', [LegalTraditionController::class, 'store']);
        Route::get('/legal-traditions/{id}/sectors', [LegalTraditionController::class, 'sectors']);
        Route::post('/legal-traditions/{id}/sectors', [LegalTraditionController::class, 'storeSector']);
        Route::patch('/legal-traditions/{id}/status', [LegalTraditionController::class, 'updateStatus']);
        Route::get('/legal-traditions/{id}', [LegalTraditionController::class, 'show']);
        Route::put('/legal-traditions/{id}', [LegalTraditionController::class, 'update']);

        Route::post('/cadastral/states', [CadastralCodeController::class, 'storeState']);
        Route::put('/cadastral/states/{id}', [CadastralCodeController::class, 'updateState']);
        Route::post('/cadastral/municipalities', [CadastralCodeController::class, 'storeMunicipality']);
        Route::put('/cadastral/municipalities/{id}', [CadastralCodeController::class, 'updateMunicipality']);
        Route::post('/cadastral/parishes', [CadastralCodeController::class, 'storeParish']);
        Route::put('/cadastral/parishes/{id}', [CadastralCodeController::class, 'updateParish']);
        Route::post('/cadastral/sectors', [CadastralCodeController::class, 'storeSector']);
        Route::put('/cadastral/sectors/{id}', [CadastralCodeController::class, 'updateSector']);

        Route::get('/document-formats', [DocumentFormatController::class, 'index']);
        Route::post('/document-formats', [DocumentFormatController::class, 'store']);
        Route::get('/document-formats/{id}', [DocumentFormatController::class, 'show']);
        Route::put('/document-formats/{id}', [DocumentFormatController::class, 'update']);

        Route::get('/statuses', [StatusController::class, 'index']);
        Route::post('/statuses', [StatusController::class, 'store']);
        Route::get('/statuses/{id}', [StatusController::class, 'show']);
        Route::put('/statuses/{id}', [StatusController::class, 'update']);
    });

    // ---- GEOGRAPHY ----
    Route::prefix('geo')->group(function () {
        Route::get('/states', [CadastralCodeController::class, 'states']);
        Route::get('/municipalities/{state}', [CadastralCodeController::class, 'municipalities']);
        Route::get('/parishes/{municipality}', [CadastralCodeController::class, 'parishes']);
        Route::get('/sectors/{parish}', [CadastralCodeController::class, 'sectors']);
        Route::get('/sectors/{sector}/ctus', [CadastralCodeController::class, 'ctusBySector']);
        Route::get('/neighborhoods', [CadastralCodeController::class, 'neighborhoods']);
    });

    // ---- APPLICATION----
    Route::middleware('module:request.view')->group(function () {
        Route::get('/application', [ApplicationController::class, 'index']);
        Route::get('/application/incomplete', [ApplicationController::class, 'incomplete']);
        Route::get('/application/statuses/catalog', [ApplicationController::class, 'statusesCatalog']);
        Route::get('/application/{id}', [ApplicationController::class, 'show']);
        Route::get('/application/{id}/complete', [ApplicationController::class, 'complete']);
        Route::get('/application/{id}/status', [ApplicationController::class, 'showStatus']);
        Route::get('/application/{id}/progress', [ApplicationController::class, 'progress']);
    });

    Route::middleware('module:request.delete')->group(function () {
        Route::get('/application/deletions/history', [ApplicationController::class, 'deletionHistory']);
        Route::delete('/application/{id}', [ApplicationController::class, 'destroy']);
    });
    
    Route::middleware('module:request.edit')->group(function () {
        Route::post('/application', [ApplicationController::class, 'store']);
        Route::put('/application/{id}', [ApplicationController::class, 'update']);
        Route::post('/application/{id}/status', [ApplicationController::class, 'storeStatus']);
        Route::put('/application/{id}/status', [ApplicationController::class, 'updateStatus']);
    });

    // ---- PERSON----
    Route::middleware('module:person.view')->group(function () {
        Route::get('/persons', [ApplicantController::class, 'index']);
        Route::get('/application/{id}/person', [ApplicantController::class, 'showByApplication']);
    });
    Route::middleware('module:person.edit')->group(function () {
        Route::post('/persons', [ApplicantController::class, 'store']);
        Route::post('/application/{id}/person', [ApplicantController::class, 'storeForApplication']);
        Route::put('/application/{id}/person', [ApplicantController::class, 'updateForApplication']);
        Route::post('/application/{id}/person/legal-entity', [ApplicantController::class, 'storeLegalEntity']);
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
        Route::get('/expedients/{id}', [ExpedientController::class, 'show']);
        Route::get('/expedients/{id}/status', [ExpedientController::class, 'status']);
        Route::get('/expedients/{id}/debug', [ExpedientController::class, 'debug']);
    });
    Route::middleware('module:record.edit')->group(function () {
        Route::post('/expedients/{id}', [ExpedientController::class, 'store']);
        Route::put('/expedients/{id}/requirements', [ExpedientController::class, 'updateRequirements']);
        Route::post('/expedients/{id}/approve', [ExpedientController::class, 'approve']);
    });

    // ---- INSPECTION ----
    Route::middleware('module:inspection.view')->group(function () {
        Route::get('/application/{id}/inspections', [InspectionController::class, 'indexByApplication']);
        Route::get('/inspections/{id}', [InspectionController::class, 'show']);
        Route::get('/inspections/{id}/progress', [InspectionController::class, 'progress']);
    });

    Route::middleware('module:inspection.edit')->group(function () {
        Route::get('/technicians', [OperationalStaffController::class, 'technicians']);
        Route::get('/coordinators', [OperationalStaffController::class, 'coordinators']);
        Route::post('/application/{id}/inspections', [InspectionController::class, 'storeForApplication']);
        Route::post('/inspections/{id}/basic-info', [InspectionController::class, 'storeBasicInfo']);
        Route::put('/inspections/{id}/basic-info', [InspectionController::class, 'updateBasicInfo']);
        Route::post('/inspections/{id}/observation', [InspectionController::class, 'observation']);
        Route::post('/inspections/{id}/boundaries', [InspectionController::class, 'updateBoundaries']);
        Route::post('/inspections/{id}/improvements', [InspectionController::class, 'updateImprovements']);
        Route::post('/inspections/{id}/benefactions', [InspectionController::class, 'updateBenefactions']);
        Route::post('/inspections/{id}/land-data', [InspectionController::class, 'updateLandData']);
        Route::post('/inspections/{id}/operational-data', [InspectionController::class, 'updateOperationalData']);
        Route::post('/inspections/{id}/culminate', [InspectionController::class, 'culminate']);
    });

    Route::middleware('module:inspection.delete')->group(function () {
        Route::delete('/inspections/{id}', [InspectionController::class, 'destroy']);
    });

    // ---- DOCUMENT---
    Route::middleware('module:document.view')->group(function () {
        Route::get('/application/{id}/documentation', [DocumentationController::class, 'show']);
        Route::get('/application/{id}/documentation/progress', [DocumentationController::class, 'progress']);
        Route::get('/application/{id}/documentation.pdf', [DocumentationController::class, 'pdf']);
    });
    
    Route::middleware('module:document.edit')->group(function () {
        Route::post('/application/{id}/documentation', [DocumentationController::class, 'store']);
        Route::put('/application/{id}/documentation', [DocumentationController::class, 'update']);
        Route::post('/application/{id}/documentation/visa', [DocumentationController::class, 'visa']);
        Route::post('/application/{id}/documentation/send-to-registry', [DocumentationController::class, 'sendToRegistry']);
        Route::post('/application/{id}/documentation/protocolize', [DocumentationController::class, 'protocolize']);
    });

});