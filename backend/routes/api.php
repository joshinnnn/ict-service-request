<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ServiceRequestController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Public routes
// Registration disabled - only admins can create users through User Management
// Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/passwordless-login', [AuthController::class, 'passwordlessLogin']);
// Apply named throttle limiter to the email check endpoint to prevent abuse
Route::post('/check-email', [AuthController::class, 'checkEmail'])->middleware('throttle:check-email');

// Public service request submission (no authentication required)
Route::post('/service-requests', [ServiceRequestController::class, 'store']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth routes
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Service Request routes
    Route::get('/service-requests', [ServiceRequestController::class, 'index']);
    Route::get('/service-requests/statistics', [ServiceRequestController::class, 'statistics']);
    Route::get('/service-requests/{id}', [ServiceRequestController::class, 'show']);
    Route::post('/service-requests/{id}/notes', [ServiceRequestController::class, 'addNote']);

    // IT Personnel and Admin routes
    Route::middleware('role:it_personnel,admin')->group(function () {
        Route::put('/service-requests/{id}', [ServiceRequestController::class, 'update']);
        Route::get('/users/it-personnel', [UserController::class, 'getITPersonnel']);
    });

    // Admin only routes
    Route::middleware('role:admin')->group(function () {
        Route::delete('/service-requests/{id}', [ServiceRequestController::class, 'destroy']);

        // User management
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::get('/users/{id}', [UserController::class, 'show']);
        Route::put('/users/{id}', [UserController::class, 'update']);
        Route::delete('/users/{id}', [UserController::class, 'destroy']);
    });
});
