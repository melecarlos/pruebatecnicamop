<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PuntoGeoreferenciaController;


// Rutas públicas (sin autenticación)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);


// Rutas protegidas (requieren autenticación con Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    
    // Puntos de Georeferencia - CRUD
    Route::get('/points', [PuntoGeoreferenciaController::class, 'index']);
    Route::get('/points/{id}', [PuntoGeoreferenciaController::class, 'show']);
    Route::post('/points', [PuntoGeoreferenciaController::class, 'store']);
    Route::put('/points/{id}', [PuntoGeoreferenciaController::class, 'update']);
    Route::delete('/points/{id}', [PuntoGeoreferenciaController::class, 'destroy']);
});