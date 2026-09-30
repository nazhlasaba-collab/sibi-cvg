<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PersonalController;
use App\Http\Controllers\ApiController;
use App\Http\Controllers\SolicitudController;
use App\Http\Controllers\DocumentoController;

// ============================
//  Rutas existentes
// ============================
Route::get('/prueba', [PersonalController::class, 'prueba']);

Route::get('/personas', [PersonalController::class, 'index']);
Route::post('/personas', [PersonalController::class, 'store']);
Route::get('/personas/{ci}', [PersonalController::class, 'show']);
Route::put('/personas/{ci}', [PersonalController::class, 'update']);
Route::delete('/personas/{ci}', [PersonalController::class, 'destroy']);

// Usuarios
Route::post('/users', [ApiController::class, 'store']);

// ============================
//  Módulo de Solicitud

// Estadísticas (antes que apiResource para no chocar con {id})
Route::get('solicitudes/estadisticas', [SolicitudController::class, 'estadisticas']);

// Cambio de estatus
Route::post('solicitudes/{id}/estatus', [SolicitudController::class, 'cambiarEstatus']);

// Asociar solicitante
Route::post('solicitudes/{id}/solicitante', [SolicitudController::class, 'asociarSolicitante']);

// Expediente
Route::get('solicitudes/{id}/expediente', [SolicitudController::class, 'expediente']);
Route::post('solicitudes/{id}/requisitos/{idRequisito}', [SolicitudController::class, 'marcarRequisito']);
Route::delete('solicitudes/{id}/requisitos/{idRequisito}', [SolicitudController::class, 'desmarcarRequisito']);

// CRUD
Route::apiResource('solicitudes', SolicitudController::class);

//Documento
Route::get('/documentos/consultar', [DocumentoController::class, 'consultar']);