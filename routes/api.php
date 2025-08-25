<?php

use App\Http\Controllers\api\AttachmentController;
use App\Http\Controllers\api\DirectPurchaseController;
use App\Http\Controllers\api\ExpenseController;
use App\Http\Controllers\api\ItemController;
use App\Http\Controllers\api\TransactionTypeController;
use App\Http\Controllers\api\UoMController;
use App\Http\Controllers\api\WasteController;
use App\Http\Controllers\api\WasteReasonController;
use App\Models\Area;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\api\AreaController;
use App\Http\Controllers\api\AuthController;
use App\Http\Controllers\api\RoleController;
use App\Http\Controllers\api\UserController;
use App\Http\Controllers\api\SeederController;
use App\Http\Controllers\api\PositionController;
use App\Http\Controllers\api\ProfileImageController;
use App\Http\Controllers\api\PasswordResetController;
use App\Http\Controllers\api\StoreLocationController;
use App\Http\Controllers\Api\MaterialRequestController;
use App\Http\Controllers\api\MaterialRequestSumController;
use App\Http\Controllers\api\StockOpnameController;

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
    // User data endpoint
    Route::get('/user', [UserController::class, 'getCurrentUser']);

    // Profile management
    Route::prefix('profile')->group(function () {
        Route::post('/update', [UserController::class, 'updateProfile']);
        Route::put('/change-password', [UserController::class, 'changePassword']);
        Route::delete('/logout', [AuthController::class, 'logout']);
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
        Route::post('/add', [PositionController::class, 'store']);
        Route::get('/{id}', [PositionController::class, 'show']);
        Route::post('/{id}/update', [PositionController::class, 'update']);
        Route::delete('/{id}/deactivate', [PositionController::class, 'deactivate']);
    });

     // Expense
    Route::prefix('expenses')->group(function () {
        Route::get('/', [ExpenseController::class, 'index']);
        Route::post('/add', [ExpenseController::class, 'store']);
        Route::get('/{id}', [ExpenseController::class, 'show']);
        Route::put('/{id}/update', [ExpenseController::class, 'update']);
    });

    // Item
    Route::prefix('items')->group(function () {
        Route::get('/', [ItemController::class, 'index']);
        Route::post('/add', [ItemController::class, 'store']);
        Route::get('/{id}', [ItemController::class, 'show']);
        Route::put('/{id}/update', [ItemController::class, 'update']);
    });

    // Transaction Type
    Route::prefix('transaction-types')->group(function () {
        Route::get('/', [TransactionTypeController::class, 'index']);
        Route::post('/add', [TransactionTypeController::class, 'store']);
        Route::get('/{id}', [TransactionTypeController::class, 'show']);
        Route::put('/{id}/update', [TransactionTypeController::class, 'update']);
    });

    // UoM
    Route::prefix('uoms')->group(function () {
        Route::get('/', [UoMController::class, 'index']);
        Route::post('/add', [UoMController::class, 'store']);
        Route::get('/{id}', [UoMController::class, 'show']);
        Route::put('/{id}/update', [UoMController::class, 'update']);
    });

    //material request
    Route::prefix('material-requests')->group(function () {
        Route::get('/', [MaterialRequestController::class, 'index']);
        Route::post('/add', [MaterialRequestController::class, 'store']);
        Route::get('/{id}', [MaterialRequestController::class, 'show']);
        Route::put('/{id}/update', [MaterialRequestController::class, 'update']);
        Route::delete('/{id}/delete', [MaterialRequestController::class, 'destroy']);
        Route::put('/{id}/approve-area-manager', [MaterialRequestController::class, 'approveAreaManager']);
        Route::put('/{id}/reject', [MaterialRequestController::class, 'reject']);
    });

    Route::prefix('material-request-sum')->group(function () {
        Route::get('/', [MaterialRequestSumController::class, 'index']);
        Route::post('/add', [MaterialRequestSumController::class, 'store']);
        Route::get('/{id}', [MaterialRequestSumController::class, 'show']);
        Route::put('/{id}/update', [MaterialRequestSumController::class, 'update']);
        Route::put('/{id}/approve-proc', [MaterialRequestSumController::class, 'approveProc']);
        Route::put('/{id}/reject-proc', [MaterialRequestSumController::class, 'rejectedProc']);
        Route::delete('/{id}/delete', [MaterialRequestSumController::class, 'destroy']);
    });

    // Direct Purchase
    Route::prefix('direct-purchases')->group(function () {
        Route::post('/add', [DirectPurchaseController::class, 'store']);
        Route::get('/', [DirectPurchaseController::class, 'index']);
        Route::get('/{id}', [DirectPurchaseController::class, 'show']);
        Route::put('/{id}', [DirectPurchaseController::class, 'update']);
        Route::delete('/{id}', [DirectPurchaseController::class, 'destroy']);

        Route::post('/{id}/approve-am', [DirectPurchaseController::class, 'approveAM']);
        Route::post('/{id}/approve-scm', [DirectPurchaseController::class, 'approveSCM']);
        Route::post('/{id}/approve-acc', [DirectPurchaseController::class, 'approveACC']);
        Route::post('/{id}/reject', [DirectPurchaseController::class, 'reject']);
    });

    // Waste Reason
    Route::prefix('waste-reasons')->group(function () {
        Route::get('/', [WasteReasonController::class, 'index']);      
        Route::post('/add', [WasteReasonController::class, 'store']);    
        Route::get('/{id}', [WasteReasonController::class, 'show']);   
        Route::put('/{id}', [WasteReasonController::class, 'update']); 
        Route::delete('/{id}', [WasteReasonController::class, 'destroy']); 
    });

    // Waste
    Route::prefix('wastes')->group(function () {
        Route::get('/', [WasteController::class, 'index']);
        Route::post('/add', [WasteController::class, 'store']);    
        Route::get('/{id}', [WasteController::class, 'show']);   
        Route::put('/{id}', [WasteController::class, 'update']); 
        Route::delete('/{id}', [WasteController::class, 'destroy']); 

        Route::post('/{id}/approve-am', [WasteController::class, 'approveAM']);
        Route::post('/{id}/approve-acc', [WasteController::class, 'approveACC']);
        Route::post('/{id}/reject', [WasteController::class, 'reject']);
    });

    Route::get('/attachments', [AttachmentController::class, 'index']);
    Route::get('/attachments/{attachment_id}', [AttachmentController::class, 'show']);

    Route::prefix('areas')->group(function () {
        Route::post('/add', [AreaController::class, 'store']);
        Route::get('/{id}', [AreaController::class, 'show']);
        Route::put('/{id}/update', [AreaController::class, 'update']);
    });

    Route::prefix('store-locations')->group(function () {
        Route::post('/add', [StoreLocationController::class, 'store']);
        Route::get('/{id}', [StoreLocationController::class, 'show']);
        Route::put('/{id}/update', [StoreLocationController::class, 'update']);
        Route::put('/{id}/deactivate', [StoreLocationController::class, 'deactivate']);
    });

    Route::prefix('profile-image')->group(function () {
        Route::post('/update-image', [ProfileImageController::class, 'updateProfileImage']);
        Route::delete('/delete-image', [ProfileImageController::class, 'deleteProfileImage']);
    });

    Route::prefix('stock-opnames')->group(function () {
        Route::get('/', [StockOpnameController::class, 'index']);
        Route::post('/add', [StockOpnameController::class, 'store']);
        Route::get('/{id}', [StockOpnameController::class, 'show']);
        Route::put('/{id}/update', [StockOpnameController::class, 'update']);
        Route::delete('/{id}/delete', [StockOpnameController::class, 'destroy']);
    });
});
