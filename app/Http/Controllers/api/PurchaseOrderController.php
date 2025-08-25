<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PurchaseOrderResource;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PurchaseOrderController extends Controller
{
    /**
     * Display a listing of purchase orders with search and filter functionality
     */
    public function index(Request $request)
    {
        $query = PurchaseOrder::with(['purchaseOrderDetail.item']);

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('purchase_order_id', 'like', "%{$search}%")
                    ->orWhere('vendor_code', 'like', "%{$search}%")
                    ->orWhere('vendor_name', 'like', "%{$search}%")
                    ->orWhere('status', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by vendor
        if ($request->filled('vendor_code')) {
            $query->where('vendor_code', $request->vendor_code);
        }

        // Filter by date range
        if ($request->filled('date_from')) {
            $query->where('purchase_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where('purchase_date', '<=', $request->date_to);
        }

        // Filter by vendor name
        if ($request->filled('vendor_name')) {
            $query->where('vendor_name', 'like', "%{$request->vendor_name}%");
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'purchase_date');
        $sortOrder = $request->get('sort_order', 'desc');

        // Validate sort fields
        $allowedSortFields = ['purchase_order_id', 'purchase_date', 'vendor_code', 'vendor_name', 'status'];
        if (!in_array($sortBy, $allowedSortFields)) {
            $sortBy = 'purchase_date';
        }

        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $perPage = min(max($perPage, 1), 100); // Limit between 1 and 100

        $purchaseOrders = $query->paginate($perPage);

        // Get available statuses for filter options
        $availableStatuses = PurchaseOrder::distinct()->pluck('status')->filter()->values();
        $availableVendors = PurchaseOrder::distinct()->pluck('vendor_code', 'vendor_name')->filter();

        return response()->json([
            'success' => true,
            'message' => 'Purchase orders retrieved successfully',
            'data' => PurchaseOrderResource::collection($purchaseOrders),
            'pagination' => [
                'current_page' => $purchaseOrders->currentPage(),
                'last_page' => $purchaseOrders->lastPage(),
                'per_page' => $purchaseOrders->perPage(),
                'total' => $purchaseOrders->total(),
                'from' => $purchaseOrders->firstItem(),
                'to' => $purchaseOrders->lastItem(),
            ],
            'filters' => [
                'available_statuses' => $availableStatuses,
                'available_vendors' => $availableVendors,
            ]
        ]);
    }

    /**
     * Store a newly created purchase order
     */
    // public function store(Request $request)
    // {
    //     $request->validate([
    //         'purchase_date' => 'required|date',
    //         'vendor_code' => 'required|string|max:50',
    //         'vendor_name' => 'required|string|max:255',
    //         'status' => 'required|string|in:pending,approved,completed,cancelled',
    //         'items' => 'required|array|min:1',
    //         'items.*.item_id' => 'required|string|exists:items,item_id',
    //         'items.*.quantity' => 'required|integer|min:1',
    //         'items.*.UoM' => 'required|string|max:20',
    //     ]);

    //     try {
    //         DB::beginTransaction();

    //         $purchaseOrder = PurchaseOrder::create([
    //             'purchase_date' => $request->purchase_date,
    //             'vendor_code' => $request->vendor_code,
    //             'vendor_name' => $request->vendor_name,
    //             'status' => $request->status,
    //         ]);

    //         // Create purchase order details
    //         foreach ($request->items as $item) {
    //             PurchaseOrderDetail::create([
    //                 'purchase_order_id' => $purchaseOrder->purchase_order_id,
    //                 'item_id' => $item['item_id'],
    //                 'quantity' => $item['quantity'],
    //                 'remaining_qty' => $item['quantity'], // Initially remaining equals quantity
    //                 'UoM' => $item['UoM'],
    //             ]);
    //         }

    //         DB::commit();

    //         return response()->json([
    //             'success' => true,
    //             'message' => 'Purchase order created successfully',
    //             'data' => new PurchaseOrderResource($purchaseOrder->load('purchaseOrderDetail.item'))
    //         ], 201);
    //     } catch (\Exception $e) {
    //         DB::rollBack();
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Failed to create purchase order: ' . $e->getMessage()
    //         ], 500);
    //     }
    // }

    /**
     * Display the specified purchase order
     */
    public function show($purchase_order_id)
    {
        try {
            $purchaseOrder = PurchaseOrder::with(['purchaseOrderDetail.item'])
                ->findOrFail($purchase_order_id);

            return response()->json([
                'success' => true,
                'message' => 'Purchase order retrieved successfully',
                'data' => new PurchaseOrderResource($purchaseOrder)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Purchase order not found'
            ], 404);
        }
    }

    /**
     * Update the specified purchase order
     */
    // public function update(Request $request, $purchase_order_id)
    // {
    //     $request->validate([
    //         'purchase_date' => 'sometimes|date',
    //         'vendor_code' => 'sometimes|string|max:50',
    //         'vendor_name' => 'sometimes|string|max:255',
    //         'status' => 'sometimes|string|in:pending,approved,completed,cancelled',
    //     ]);

    //     try {
    //         $purchaseOrder = PurchaseOrder::findOrFail($purchase_order_id);

    //         // Only allow status updates for certain conditions
    //         if ($request->has('status') && $purchaseOrder->status === 'completed') {
    //             return response()->json([
    //                 'success' => false,
    //                 'message' => 'Cannot update completed purchase order'
    //             ], 400);
    //         }

    //         $purchaseOrder->update($request->only(['purchase_date', 'vendor_code', 'vendor_name', 'status']));

    //         return response()->json([
    //             'success' => true,
    //             'message' => 'Purchase order updated successfully',
    //             'data' => new PurchaseOrderResource($purchaseOrder->load('purchaseOrderDetail.item'))
    //         ]);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Failed to update purchase order: ' . $e->getMessage()
    //         ], 500);
    //     }
    // }

    /**
     * Get purchase order statistics
     */
    // public function statistics()
    // {
    //     try {
    //         $stats = [
    //             'total_orders' => PurchaseOrder::count(),
    //             'pending_orders' => PurchaseOrder::where('status', 'pending')->count(),
    //             'approved_orders' => PurchaseOrder::where('status', 'approved')->count(),
    //             'completed_orders' => PurchaseOrder::where('status', 'completed')->count(),
    //             'cancelled_orders' => PurchaseOrder::where('status', 'cancelled')->count(),
    //             'this_month_orders' => PurchaseOrder::whereMonth('purchase_date', Carbon::now()->month)->count(),
    //             'total_vendors' => PurchaseOrder::distinct('vendor_code')->count(),
    //         ];

    //         return response()->json([
    //             'success' => true,
    //             'message' => 'Statistics retrieved successfully',
    //             'data' => $stats
    //         ]);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Failed to get statistics: ' . $e->getMessage()
    //         ], 500);
    //     }
    // }
}
