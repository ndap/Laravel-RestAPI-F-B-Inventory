<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\api\AuthController;
use App\Http\Controllers\api\RoleController;
use App\Http\Controllers\api\UserController;

Route::get('/users', [UserController::class, 'getUser']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);


Route::middleware('auth:sanctum')->group(function () {
    Route::prefix('role')->group(function () {
        Route::get('/role', [RoleController::class, 'index']);
        Route::post('/role/add', [RoleController::class, 'create']);
        Route::get('/role/{id}', [RoleController::class, 'show']);
        Route::put('/role/{id}/update', [RoleController::class, 'update']);
        Route::delete('/role/{id}/delete', [RoleController::class, 'delete']);
    });
});
