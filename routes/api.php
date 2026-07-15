<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json(['success' => true, 'message' => 'API is running']);
});

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth:api')->group(function () {
    Route::post('/users', [UserProfileController::class, 'store']);
    Route::get('/users', [UserProfileController::class, 'index']);
    Route::get('/users/{id}', [UserProfileController::class, 'show']);
    Route::put('/users/{id}', [UserProfileController::class, 'update']);
    Route::delete('/users/{id}', [UserProfileController::class, 'destroy']);
});
