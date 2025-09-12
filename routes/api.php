<?php

use App\Http\Controllers\api\TaskController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\api\UoMController;
use App\Http\Controllers\api\AreaController;
use App\Http\Controllers\api\AuthController;
use App\Http\Controllers\api\GRPOController;
use App\Http\Controllers\api\ItemController;
use App\Http\Controllers\api\RoleController;
use App\Http\Controllers\api\UserController;
use App\Http\Controllers\api\WasteController;
use App\Http\Controllers\api\SeederController;
use App\Http\Controllers\api\ExpenseController;
use App\Http\Controllers\api\PositionController;
use App\Http\Controllers\api\AttachmentController;
use App\Http\Controllers\api\TransferInController;
use App\Http\Controllers\api\StockOpnameController;
use App\Http\Controllers\api\TransferOutController;
use App\Http\Controllers\api\WasteReasonController;
use App\Http\Controllers\api\NotificationController;
use App\Http\Controllers\api\ProfileImageController;
use App\Http\Controllers\api\PasswordResetController;
use App\Http\Controllers\api\PurchaseOrderController;
use App\Http\Controllers\api\StoreLocationController;
use App\Http\Controllers\api\DirectPurchaseController;
use App\Http\Controllers\Api\MaterialRequestController;
use App\Http\Controllers\api\TransactionTypeController;
use App\Http\Controllers\api\MaterialRequestSumController;
use App\Http\Controllers\api\RawMaterialController;
use App\Http\Controllers\api\ItemUoMTypeTransController;
use App\Http\Controllers\api\AuthRefreshController;

Route::get('/users', [UserController::class, 'getUser']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/seeder', [SeederController::class, 'index']);
Route::post('/forgot-password', [PasswordResetController::class, 'forgotPassword']);
Route::post('/verify-token', [PasswordResetController::class, 'verifyToken']); // TAMBAHKAN BARIS INI
Route::post('/reset-password', [PasswordResetController::class, 'resetPassword']);

// Public endpoints for dropdown data
Route::get('/areas/dropdown', [AreaController::class, 'index']);
Route::get('/store-locations/dropdown', [StoreLocationController::class, 'index']);
Route::get('/positions/dropdown', [PositionController::class, 'index']);

// Auth routes
Route::middleware('auth:sanctum')->group(function () {
    // User data endpoint
    Route::get('/user', [UserController::class, 'getCurrentUser']);

    // Token management endpoints
    Route::prefix('auth')->group(function () {
        Route::post('/refresh', [AuthRefreshController::class, 'refresh']);
        Route::get('/validate', [AuthRefreshController::class, 'validate']);
        Route::get('/info', [AuthRefreshController::class, 'info']);
    });

    // Profile management
    Route::prefix('profile')->group(function () {
        Route::post('/update', [UserController::class, 'updateProfile']);
        Route::put('/change-password', [UserController::class, 'changePassword']);
        Route::delete('/logout', [AuthController::class, 'logout']);
    });

    // Task
    Route::prefix('tasks')->group(function () {
        Route::get('/', [TaskController::class, 'index']);
        Route::post('/{task_id}/complete', [TaskController::class, 'complete']); // opsional
    });

    // User management (admin)
    Route::prefix('users')->group(function () {
        Route::get('/{employee_id}', [UserController::class, 'show']);
        Route::put('/{employee_id}/update-data', [UserController::class, 'updateUserData']);
        Route::put('/{employee_id}/approve-user', [UserController::class, 'approveUser']);
        Route::put('/{employee_id}/deactivate', [UserController::class, 'deactivate']);
        Route::put('/{employee_id}/reactivate', [UserController::class, 'reactivate']);
        Route::delete('/{employee_id}/reject', [UserController::class, 'rejected']);
        Route::put('/{employee_id}/reactivate', [UserController::class, 'userActivate']);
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
        Route::post('/{id}/update', [PositionController::class, 'update']);
        Route::put('/{id}/deactivate', [PositionController::class, 'deactivate']);
        Route::put('/{id}/activate', [PositionController::class, 'positionActivate']);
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

    // Item UoM Type Trans
    Route::prefix('item-uom-type-trans')->group(function () {
        Route::get('/', [ItemUoMTypeTransController::class, 'index']);
        Route::post('/add', [ItemUoMTypeTransController::class, 'store']);
        Route::get('/{id}', [ItemUoMTypeTransController::class, 'show']);
        Route::put('/{id}/update', [ItemUoMTypeTransController::class, 'update']);
        Route::delete('/{id}/delete', [ItemUoMTypeTransController::class, 'destroy']);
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
        Route::put('/{id}/decline', [MaterialRequestController::class, 'decline']);
    });

    Route::prefix('material-request-sum')->group(function () {
        Route::get('/', [MaterialRequestSumController::class, 'index']);
        Route::post('/add', [MaterialRequestSumController::class, 'store']);
        Route::get('/available-material-requests', [MaterialRequestSumController::class, 'availableMaterialRequest']);
        Route::get('/test', function () {
            return response()->json(['message' => 'Test route works']);
        });
        Route::get('/test-data', function () {
            $count = App\Models\MaterialRequest::where('status', 'approved area manager')->where('isSubmission', false)->count();
            return response()->json([
                'message' => 'Test data endpoint',
                'approved_count' => $count,
                'all_statuses' => App\Models\MaterialRequest::select('status')->distinct()->pluck('status'),
                'isSubmission_true' => App\Models\MaterialRequest::where('isSubmission', true)->count(),
                'isSubmission_false' => App\Models\MaterialRequest::where('isSubmission', false)->count(),
            ]);
        });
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
        Route::get('/', [AreaController::class, 'index']);
        Route::post('/add', [AreaController::class, 'store']);
        Route::get('/{id}', [AreaController::class, 'show']);
        Route::put('/{id}/update', [AreaController::class, 'update']);
        Route::put('/{id}/deactivate', [AreaController::class, 'deactivate']);
        Route::put('/{id}/activate', [AreaController::class, 'areaActivate']);
    });

    Route::prefix('store-locations')->group(function () {
        Route::get('/', [StoreLocationController::class, 'index']);
        Route::post('/add', [StoreLocationController::class, 'store']);
        Route::get('/{id}', [StoreLocationController::class, 'show']);
        Route::put('/{id}/update', [StoreLocationController::class, 'update']);
        Route::put('/{id}/deactivate', [StoreLocationController::class, 'deactivate']);
        Route::put('/{id}/activate', [StoreLocationController::class, 'storeLocationActivate']);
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
        Route::put('/{id}/submit', [StockOpnameController::class, 'submit']);
        Route::delete('/{id}/delete', [StockOpnameController::class, 'destroy']);
    });

    Route::prefix('transfer-outs')->group(function () {
        Route::get('/', [TransferOutController::class, 'index']);
        Route::post('/add', [TransferOutController::class, 'store']);
        Route::get('/{id}', [TransferOutController::class, 'show']);
        Route::put('/{id}/update', [TransferOutController::class, 'update']);
        Route::delete('/{id}/delete', [TransferOutController::class, 'destroy']);
        Route::put('/{id}/approve-area-manager', [TransferOutController::class, 'approveAreaManager']);
        Route::put('/{id}/reject', [TransferOutController::class, 'reject']);
    });

    Route::prefix('transfer-ins')->group(function () {
        Route::get('/', [TransferInController::class, 'index']);
        Route::get('/available-transfer-outs', [TransferInController::class, 'availableTransferOut']);
        Route::post('/add', [TransferInController::class, 'store']);
        Route::get('/{id}', [TransferInController::class, 'show']);
        Route::put('/{id}/update', [TransferInController::class, 'update']);
        Route::delete('/{id}/delete', [TransferInController::class, 'destroy']);
        Route::put('/{id}/approve-supply-chain-management', [TransferInController::class, 'approveSCM']);
        Route::put('/{id}/reject', [TransferInController::class, 'reject']);
    });

    Route::prefix('grpos')->group(function () {
        Route::get('/', [GRPOController::class, 'index']);
        Route::post('/add', [GRPOController::class, 'store']);
        Route::get('/{id}', [GRPOController::class, 'show']);
        Route::put('/{id}/update', [GRPOController::class, 'update']);
        Route::post('/{id}/approve-sc', [GRPOController::class, 'approveSC']);
        Route::post('/{id}/reject', [GRPOController::class, 'reject']);
    });

    Route::prefix('purchase-orders')->group(function () {
        Route::get('/', [PurchaseOrderController::class, 'index']);
        Route::get('/{id}', [PurchaseOrderController::class, 'show']);
    });

    Route::prefix('notifications')->group(function () {
        Route::get('/', [NotificationController::class, 'index']);
        Route::get('/unread', [NotificationController::class, 'unRead']);
        Route::get('/{id}/read', [NotificationController::class, 'read']);
        Route::get('/read-all', [NotificationController::class, 'readAll']);
        Route::delete('/{id}/delete', [NotificationController::class, 'delete']);
        Route::delete('/delete-all', [NotificationController::class, 'deleteAll']);
    });

    Route::prefix('raw-materials')->group(function () {
        Route::get('/', [RawMaterialController::class, 'index']);
        Route::get('/{id}', [RawMaterialController::class, 'show']);
        Route::post('/add', [RawMaterialController::class, 'store']);
        Route::put('/{id}/update', [RawMaterialController::class, 'update']);
    });
});
