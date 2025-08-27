<?php

namespace App\Http\Controllers\api;

use App\Models\Waste;
use App\Models\WasteDetail;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Resources\WasteResource;
use Dotenv\Store\File\Reader;

class WasteController extends Controller
{
    public function index(Request $request)
    {
        $query = Waste::with([
            'wasteDetail.wasteReason',
            'createdBy',
            'approvedAMBy',
            'approvedACCBy',
            'rejectedBy'
        ]);

        $user = $request->user()->load(['area', 'storeLocation']);
        // Get the area_id from user's direct area_id or from store_location->area_id
        $userAreaId = $user->area_id;
        $userStoreId = $user->store_location_id;

        // Check if user has area with area_name 'All' - if so, show all material requests
        $userAreaName = $user->area ? $user->area->area_name : null;

        // Apply area filtering based on user permissions and area
        if ($userAreaName !== 'All') {
            if ($user->canAction('approved_am_waste')) {
                // Area Manager can see direct purchases from users in their area
                $query->whereHas('createdBy', function ($subQuery) use ($userAreaId) {
                    $subQuery->where(function ($areaQuery) use ($userAreaId) {
                        // Check if created_by user has direct area_id that matches
                        $areaQuery->where('area_id', $userAreaId);
                    });
                });
            } else {
                // Regular user can only see direct purchases from their store location
                $query->whereHas('createdBy', function ($subQuery) use ($userStoreId) {
                    $subQuery->where('store_location_id', $userStoreId);
                });
            }
        } else {
            if ($user->canAction('approved_acc_waste')) {
                $query->where('approved_am_by_id', '!=', null);
            }
        }

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('waste_id', 'like', '%' . $search . '%')
                    ->orWhere('remarks', 'like', '%' . $search . '%')
                    ->orWhereHas('createdBy', function ($userQuery) use ($search) {
                        $userQuery->where('full_name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('wasteDetail.wasteReason', function ($reasonQuery) use ($search) {
                        $reasonQuery->where('waste_name', 'like', '%' . $search . '%');
                    });
            });
        }

        // Filter by status
        if ($request->has('status') && $request->status) {
            if ($request->status === 'approved_am') {
                $query->whereNotNull('approved_am_by_id');
            } elseif ($request->status === 'approved_acc') {
                $query->whereNotNull('approved_acc_by_id');
            } elseif ($request->status === 'rejected') {
                $query->whereNotNull('rejected_by_id');
            } elseif ($request->status === 'pending') {
                $query->whereNull('approved_am_by_id')
                    ->whereNull('approved_acc_by_id')
                    ->whereNull('rejected_by_id');
            }
        }

        // Filter by waste_date range
        if ($request->has('start_date') && $request->start_date) {
            $query->where('waste_date', '>=', $request->start_date);
        }
        if ($request->has('end_date') && $request->end_date) {
            $query->where('waste_date', '<=', $request->end_date);
        }

        // Filter by created_by
        if ($request->has('created_by_id') && $request->created_by_id) {
            $query->where('created_by_id', $request->created_by_id);
        }

        // Filter by waste reason
        if ($request->has('waste_reason_id') && $request->waste_reason_id) {
            $query->whereHas('wasteDetail', function ($subQuery) use ($request) {
                $subQuery->where('waste_reason_id', $request->waste_reason_id);
            });
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $wastes = $query->paginate($perPage);

        return response()->json([
            'data' => WasteResource::collection($wastes),
            'pagination' => [
                'current_page' => $wastes->currentPage(),
                'last_page' => $wastes->lastPage(),
                'per_page' => $wastes->perPage(),
                'total' => $wastes->total(),
            ]
        ]);
    }

    public function show($id)
    {
        $waste = Waste::with([
            'createdBy',
            'approvedAMBy',
            'approvedACCBy',
            'rejectedBy',
            'wasteDetail.wasteReason'
        ])->findOrFail($id);

        return new WasteResource($waste);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user->canAction('create_waste')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'waste_date' => 'required|date',
            'remarks' => 'required|string',
            'detail.item_id' => 'required|exists:items,item_id',
            'detail.quantity' => 'required|numeric|min:1',
            'detail.waste_reason_id' => 'required|exists:waste_reasons,waste_reason_id',
        ]);

        DB::beginTransaction();
        try {
            $waste = Waste::create([
                'waste_id' => (string) Str::uuid(),
                'waste_date' => $request->waste_date,
                'created_by_id' => $user->employee_id,
                'remarks' => $request->remarks,
            ]);

            WasteDetail::create([
                'waste_detail_id' => (string) Str::uuid(),
                'waste_id' => $waste->waste_id,
                'item_id' => $request->detail['item_id'],
                'quantity' => $request->detail['quantity'],
                'waste_reason_id' => $request->detail['waste_reason_id'],
            ]);

            DB::commit();
            return response()->json([
                'message' => 'Waste created',
                'data' => new WasteResource($waste->fresh([
                    'createdBy',
                    'wasteDetail.wasteReason'
                ]))
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed', 'error' => $e->getMessage()], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('edit_waste')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'waste_date' => 'sometimes|date',
            'remarks' => 'sometimes|string',
            'detail.item_id' => 'sometimes|exists:items,item_id',
            'detail.quantity' => 'sometimes|numeric|min:1',
            'detail.waste_reason_id' => 'sometimes|exists:waste_reasons,waste_reason_id',
        ]);

        $waste = Waste::findOrFail($id);

        DB::beginTransaction();
        try {
            if ($request->has('waste_date')) $waste->waste_date = $request->waste_date;
            if ($request->has('remarks')) $waste->remarks = $request->remarks;
            $waste->save();

            if ($request->has('detail')) {
                $detail = $waste->wasteDetail;
                if ($detail) {
                    if (isset($request->detail['item_id'])) $detail->item_id = $request->detail['item_id'];
                    if (isset($request->detail['quantity'])) $detail->quantity = $request->detail['quantity'];
                    if (isset($request->detail['waste_reason_id'])) $detail->waste_reason_id = $request->detail['waste_reason_id'];
                    $detail->save();
                }
            }

            DB::commit();
            return response()->json([
                'message' => 'Waste updated',
                'data' => new WasteResource($waste->fresh([
                    'createdBy',
                    'wasteDetail.wasteReason'
                ]))
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed', 'error' => $e->getMessage()], 500);
        }
    }

    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('delete_waste')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }
        $waste = Waste::findOrFail($id);

        DB::beginTransaction();
        try {
            $waste->wasteDetail()->delete();
            $waste->delete();
            DB::commit();
            return response()->json(['message' => 'Waste deleted']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed', 'error' => $e->getMessage()], 500);
        }
    }

    public function approveAM(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('approved_am_waste')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $waste = Waste::findOrFail($id);

        if ($waste->approved_am_by_id || $waste->approved_am_at) {
            return response()->json(['message' => 'Already approved by AM'], 400);
        }

        $waste->update([
            'approved_am_by_id' => $user->employee_id,
            'approved_am_at' => now(),
            'rejected_by_id' => null,
            'rejected_at' => null,
            'rejected_reason' => null,
        ]);

        return response()->json([
            'message' => 'Approved by Area Manager',
            'data' => new WasteResource($waste->fresh([
                'createdBy',
                'approvedAMBy',
                'approvedACCBy',
                'rejectedBy',
                'wasteDetail.wasteReason'
            ]))
        ]);
    }

    public function approveACC(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('approved_acc_waste')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $waste = Waste::findOrFail($id);

        if (!$waste->approved_am_by_id) {
            return response()->json(['message' => 'Must be approved by AM first'], 400);
        }
        if ($waste->approved_acc_by_id || $waste->approved_acc_at) {
            return response()->json(['message' => 'Already approved by ACC'], 400);
        }

        $waste->update([
            'approved_acc_by_id' => $user->employee_id,
            'approved_acc_at' => now(),
            'rejected_by_id' => null,
            'rejected_at' => null,
            'rejected_reason' => null,
        ]);

        return response()->json([
            'message' => 'Approved by ACC',
            'data' => new WasteResource($waste->fresh([
                'createdBy',
                'approvedAMBy',
                'approvedACCBy',
                'rejectedBy',
                'wasteDetail.wasteReason'
            ]))
        ]);
    }

    public function reject(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('rejected_waste')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $waste = Waste::findOrFail($id);

        // Tidak bisa reject jika sudah approved ACC
        if ($waste->approved_acc_by_id) {
            return response()->json(['message' => 'Cannot reject, already approved by ACC'], 400);
        }

        $validated = $request->validate([
            'rejected_reason' => 'required|string'
        ]);

        $waste->update([
            'rejected_by_id' => $user->employee_id,
            'rejected_at' => now(),
            'rejected_reason' => $request->rejected_reason,
            'approved_am_by_id' => null,
            'approved_am_at' => null,
            'approved_acc_by_id' => null,
            'approved_acc_at' => null,
        ]);

        return response()->json([
            'message' => 'Waste rejected',
            'data' => new WasteResource($waste->fresh([
                'createdBy',
                'approvedAMBy',
                'approvedACCBy',
                'rejectedBy',
                'wasteDetail.wasteReason'
            ]))
        ]);
    }
}
