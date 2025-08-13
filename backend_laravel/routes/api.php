<?php

use App\Http\Controllers\Api\MaterialRequestController;
use App\Http\Controllers\api\SeederController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\api\AuthController;
use App\Http\Controllers\api\RoleController;
use App\Http\Controllers\api\UserController;
use App\Http\Controllers\api\PositionController;
use App\Http\Controllers\api\PasswordResetController;
use App\Http\Controllers\api\AreaController;
use App\Http\Controllers\api\StoreLocationController;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

Route::get('/users', [UserController::class, 'getUser']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/seeder', [SeederController::class, 'index']);
Route::post('/forgot-password', [PasswordResetController::class, 'forgotPassword']);
Route::post('/verify-token', [PasswordResetController::class, 'verifyToken']); // TAMBAHKAN BARIS INI
Route::post('/reset-password', [PasswordResetController::class, 'resetPassword']);

// Public endpoints for dropdown data
Route::get('/areas', [AreaController::class, 'index']);
Route::get('/store-locations', [StoreLocationController::class, 'index']);
Route::get('/positions', [PositionController::class, 'index']);

// Auth routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/profile', [AuthController::class, 'getProfile']);
    Route::post('/profile/update', [AuthController::class, 'updateProfile']);
    
    // User data endpoint
    Route::get('/user', [UserController::class, 'getCurrentUser']);


    // Profile management
    Route::prefix('profile')->group(function () {
        Route::post('/update', [UserController::class, 'updateProfile']);
        Route::post('/update-image', [AuthController::class, 'updateProfileImage']);
        Route::put('/change-password', [UserController::class, 'changePassword']);
    });

    // User management (admin)
    Route::prefix('users')->group(function () {
        Route::get('/{employee_id}', [UserController::class, 'show']);
        Route::put('/{employee_id}/approve-user', [UserController::class, 'approveUser']);
    });

    // Role
    Route::prefix('role')->group(function () {
        Route::get('/', [RoleController::class, 'index']);
        Route::post('/add', [RoleController::class, 'store']);
        Route::get('/{id}', [RoleController::class, 'show']);
        Route::put('/{id}/update', [RoleController::class, 'update']);
        Route::delete('/{id}/delete', [RoleController::class, 'destroy']);
    });

    // Position
    Route::prefix('positions')->group(function () {
        Route::get('/', [PositionController::class, 'index']);
        Route::post('/add', [PositionController::class, 'store']);
        Route::get('/{id}', [PositionController::class, 'show']);
        Route::put('/{id}/update', [PositionController::class, 'update']);
        Route::delete('/{id}/delete', [PositionController::class, 'destroy']);
    });

    //material request
    Route::prefix('material-requests')->group(function () {
        Route::get('/', [MaterialRequestController::class, 'index']);
        Route::post('/add', [MaterialRequestController::class, 'store']);
        Route::get('/{id}', [MaterialRequestController::class, 'show']);
        Route::put('/{id}/update', [MaterialRequestController::class, 'update']);
        Route::delete('/{id}/delete', [MaterialRequestController::class, 'destroy']);
    });
});

// Profile Image Routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/profile/update-image', [App\Http\Controllers\api\ProfileImageController::class, 'updateProfileImage']);
    Route::delete('/profile/delete-image', [App\Http\Controllers\api\ProfileImageController::class, 'deleteProfileImage']);
});
