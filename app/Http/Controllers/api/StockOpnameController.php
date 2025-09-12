<?php

namespace App\Http\Controllers\api;

use Exception;
use App\Models\Item;
use App\Models\StockOpname;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Resources\StockOpnameResource;
use App\Http\Controllers\api\TaskController;

class StockOpnameController extends Controller
{
    public function index(Request $request)
    {
        $query = StockOpname::with('stockOpnameDetail');

        $user  = $request->user();
        $userStoreId = $user->store_location_id;

        if ($user->store_location_id != null) {
            $query->whereHas('createdBy', function ($subQuery) use ($userStoreId) {
                $subQuery->where('store_location_id', $userStoreId);
            });
        }

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('stock_opname_id', 'like', '%' . $search . '%')
                    ->orWhereHas('storeLocationBy', function ($storeQuery) use ($search) {
                        $storeQuery->where('store_name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('countedBy', function ($userQuery) use ($search) {
                        $userQuery->where('full_name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('preparedBy', function ($userQuery) use ($search) {
                        $userQuery->where('full_name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('createdBy', function ($userQuery) use ($search) {
                        $userQuery->where('full_name', 'like', '%' . $search . '%');
                    });
            });
        }

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        // Filter by stock opname date range
        if ($request->has('start_date') && $request->start_date) {
            $query->where('stock_opname_date', '>=', $request->start_date);
        }

        if ($request->has('end_date') && $request->end_date) {
            $query->where('stock_opname_date', '<=', $request->end_date);
        }

        // Filter by input date range
        if ($request->has('input_start_date') && $request->input_start_date) {
            $query->where('input_date', '>=', $request->input_start_date);
        }

        if ($request->has('input_end_date') && $request->input_end_date) {
            $query->where('input_date', '<=', $request->input_end_date);
        }

        // Filter by store location
        if ($request->has('store_location_by_id') && $request->store_location_by_id) {
            $query->where('store_location_by_id', $request->store_location_by_id);
        }

        // Filter by counted by
        if ($request->has('counted_by_id') && $request->counted_by_id) {
            $query->where('counted_by_id', $request->counted_by_id);
        }

        // Filter by prepared by
        if ($request->has('prepared_by_id') && $request->prepared_by_id) {
            $query->where('prepared_by_id', $request->prepared_by_id);
        }

        // Filter by created by
        if ($request->has('created_by_id') && $request->created_by_id) {
            $query->where('created_by_id', $request->created_by_id);
        }

        // Filter by created date range
        if ($request->has('created_start_date') && $request->created_start_date) {
            $query->where('created_at', '>=', $request->created_start_date);
        }

        if ($request->has('created_end_date') && $request->created_end_date) {
            $query->where('created_at', '<=', $request->created_end_date);
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $stockOpname = $query->paginate($perPage);

        return response()->json([
            'data' => StockOpnameResource::collection($stockOpname),
            'pagination' => [
                'current_page' => $stockOpname->currentPage(),
                'last_page' => $stockOpname->lastPage(),
                'per_page' => $stockOpname->perPage(),
                'total' => $stockOpname->total(),
            ]
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'stock_opname_date' => 'required',
            'input_date' => 'required',
            'store_location_by_id' => 'required|exists:store_location,store_location_id',
            'counted_by_id' => 'required|exists:users,employee_id',
            'prepared_by_id' => 'required|exists:users,employee_id',
            'details' => 'required|array|min:1',
            'details.*.item_id' => 'required|exists:items,item_id',
            'details.*.quantity' => 'required|integer|min:1',
            'action' => 'sometimes|in:save,submit' // <-- opsi save/submit
        ]);

        $user = $request->user();
        if (!$user->canAction('create_stock_opname')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // Check UoM and Transaction Type configuration
        foreach ($validated['details'] as $detail) {
            $item = Item::with('itemUoMTypeTrans')->find($detail['item_id']);
            if (!$item || !$item->itemUoMTypeTrans()->exists()) {
                return response()->json([
                    'message' => 'The selected item does not have UoM and Transaction Type configuration.',
                    'item_id' => $detail['item_id']
                ], 422);
            }
        }

        $action = $validated['action'] ?? 'save';
        $status = $action === 'submit' ? 'submitted' : 'draft';

        DB::beginTransaction();
        try {
            $stockOpname = StockOpname::create([
                'stock_opname_date' => $validated['stock_opname_date'],
                'input_date' => $validated['input_date'],
                'store_location_by_id' => $validated['store_location_by_id'],
                'counted_by_id' => $validated['counted_by_id'],
                'prepared_by_id' => $user->employee_id,
                'status' => $status,
                'created_by_id' => $user->employee_id,
                'created_at' => now(),
            ]);

            foreach ($validated['details'] as $detail) {
                $stockOpname->stockOpnameDetail()->create([
                    'item_id' => $detail['item_id'],
                    'quantity' => $detail['quantity']
                ]);
            }

            DB::commit();

            if ($status === 'submitted') {
                TaskController::createStockOpnameTasks();
            }

            return response()->json([
                'message' => $status === 'submitted' ? 'Stock opname submitted successfully' : 'Stock opname saved as draft',
                'data' => new StockOpnameResource($stockOpname)
            ], $status === 'submitted' ? 201 : 201);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function show($stock_opname_id)
    {
        $stockOpname = StockOpname::with('stockOpnameDetail')->findOrFail($stock_opname_id);
        return response()->json([
            'data' => new StockOpnameResource($stockOpname)
        ]);
    }

    public function update(Request $request, $stock_opname_id)
    {
        $validated = $request->validate([
            'stock_opname_date' => 'sometimes',
            'input_date' => 'sometimes',
            'store_location_by_id' => 'sometimes|exists:store_location,store_location_id',
            'counted_by_id' => 'sometimes|exists:users,employee_id',
            'prepared_by_id' => 'sometimes|exists:users,employee_id',
            'details' => 'sometimes|array|min:1',
            'details.*.item_id' => 'sometimes|exists:items,item_id',
            'details.*.quantity' => 'sometimes|integer|min:1',
            'action' => 'sometimes|in:save,submit' // <-- opsi save/submit pada update
        ]);

        $user = $request->user();
        if (!$user->canAction('edit_stock_opname')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // Check UoM and Transaction Type configuration
        if (isset($validated['details'])) {
            foreach ($validated['details'] as $detail) {
                $item = Item::with('itemUoMTypeTrans')->find($detail['item_id']);
                if (!$item || !$item->itemUoMTypeTrans()->exists()) {
                    return response()->json([
                        'message' => 'The selected item does not have UoM and Transaction Type configuration.',
                        'item_id' => $detail['item_id']
                    ], 422);
                }
            }
        }

        DB::beginTransaction();
        try {
            $stockOpname = StockOpname::findOrFail($stock_opname_id);
            if ($stockOpname->status === 'submitted') {
                throw new Exception('Cannot update submitted stock opname');
            }

            // Tentukan status baru hanya jika action dikirim, jika tidak pertahankan status lama
            $action = $validated['action'] ?? null;
            if ($action === 'submit') {
                $newStatus = 'submitted';
            } elseif ($action === 'save') {
                $newStatus = 'draft';
            } else {
                $newStatus = $stockOpname->status;
            }

            $stockOpname->update([
                'stock_opname_date' => $validated['stock_opname_date'] ?? $stockOpname->stock_opname_date,
                'input_date' => $validated['input_date'] ?? $stockOpname->input_date,
                'store_location_by_id' => $validated['store_location_by_id'] ?? $stockOpname->store_location_by_id,
                'counted_by_id' => $validated['counted_by_id'] ?? $stockOpname->counted_by_id,
                'prepared_by_id' => $validated['prepared_by_id'] ?? $stockOpname->prepared_by_id,
                'status' => $newStatus,
                'updated_at' => now()
            ]);

            if (isset($validated['details'])) {
                $stockOpname->stockOpnameDetail()->delete();
                foreach ($validated['details'] as $detail) {
                    $stockOpname->stockOpnameDetail()->create([
                        'item_id' => $detail['item_id'],
                        'quantity' => $detail['quantity']
                    ]);
                }
            }

            DB::commit();

            // Jika berubah menjadi submitted, update task
            if ($newStatus === 'submitted') {
                TaskController::createStockOpnameTasks();
            }

            return response()->json([
                'message' => $newStatus === 'submitted' ? 'Stock opname submitted successfully.' : 'Successfully updated stock opname.',
                'data' => new StockOpnameResource($stockOpname)
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function submit(Request $request, $stock_opname_id)
    {
        $user = $request->user();
        if (!$user->canAction('create_stock_opname' || 'edit_stock_opname' || 'delete_stock_opname')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        DB::beginTransaction();
        try {
            $stockOpname = StockOpname::findOrFail($stock_opname_id);

            if ($stockOpname->status === 'completed') {
                throw new Exception('Stock opname is already submitted');
            }

            $stockOpname->update([
                'status' => 'submitted',
                'updated_at' => now()
            ]);

            DB::commit();
            return response()->json([
                'message' => 'Successfully submitted stock opname.',
                'data' => new StockOpnameResource($stockOpname)
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function destroy(Request $request, $stock_opname_id)
    {
        $user = $request->user();
        if (!$user->canAction('delete_stock_opname')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $stockOpname = StockOpname::with('stockOpnameDetail')->findOrFail($stock_opname_id);
        if ($stockOpname->status === 'submitted') {
            throw new Exception('Cannot delete submitted stock opname');
        }

        $stockOpname->stockOpnameDetail()->delete();
        $stockOpname->delete();
        return response()->json([
            'message' => 'Successfully deleted stock opname'
        ]);
    }
}
