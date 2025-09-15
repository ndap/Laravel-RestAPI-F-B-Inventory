<?php

namespace App\Http\Controllers\api;

use App\Models\User;
use App\Models\MRSumTrans;
use Illuminate\Http\Request;
use App\Models\MaterialRequest;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\MaterialRequestSummarize;
use App\Notifications\RejectNotification;
use App\Notifications\ApproveNotification;
use App\Http\Resources\MaterialRequestResource;
use App\Http\Resources\MaterialRequestSumResource;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\api\TaskController;

class MaterialRequestSumController extends Controller
{
    public function index(Request $request)
    {
        try {
            $query = MaterialRequestSummarize::with([
                'materialRequestSumTrans.materialRequest.createdBy',
                'materialRequestSumTrans.materialRequest.materialRequestDetail.item',
                'approvedProcBy',
                'rejectedProcBy',
                'createdBy'
            ]);

            // Search functionality
            if ($request->has('search') && $request->search) {
                $search = $request->search;
                $query->where(function ($searchQuery) use ($search) {
                    $searchQuery->where('material_request_sum_id', 'like', '%' . $search . '%')
                        ->orWhere('rejected_remarks', 'like', '%' . $search . '%')
                        ->orWhereHas('createdBy', function ($userQuery) use ($search) {
                            $userQuery->where('full_name', 'like', '%' . $search . '%');
                        })
                        ->orWhereHas('approvedProcBy', function ($userQuery) use ($search) {
                            $userQuery->where('full_name', 'like', '%' . $search . '%');
                        })
                        ->orWhereHas('rejectedProcBy', function ($userQuery) use ($search) {
                            $userQuery->where('full_name', 'like', '%' . $search . '%');
                        });
                });
            }

            // Filter by status
            if ($request->has('status') && $request->status) {
                $query->where('status', $request->status);
            }

            // Filter by created date range
            if ($request->has('start_date') && $request->start_date) {
                $query->where('created_at', '>=', $request->start_date);
            }

            if ($request->has('end_date') && $request->end_date) {
                $query->where('created_at', '<=', $request->end_date);
            }

            // Filter by created by
            if ($request->has('created_by_id') && $request->created_by_id) {
                $query->where('created_by_id', $request->created_by_id);
            }

            // Filter by approved by
            if ($request->has('approved_proc_by_id') && $request->approved_proc_by_id) {
                $query->where('approved_proc_by_id', $request->approved_proc_by_id);
            }

            // Filter by rejected by
            if ($request->has('rejected_proc_by_id') && $request->rejected_proc_by_id) {
                $query->where('rejected_proc_by_id', $request->rejected_proc_by_id);
            }

            // Filter by approval date range
            if ($request->has('approved_start_date') && $request->approved_start_date) {
                $query->where('approved_proc_at', '>=', $request->approved_start_date);
            }

            if ($request->has('approved_end_date') && $request->approved_end_date) {
                $query->where('approved_proc_at', '<=', $request->approved_end_date);
            }

            // Filter by rejection date range
            if ($request->has('rejected_start_date') && $request->rejected_start_date) {
                $query->where('rejected_proc_at', '>=', $request->rejected_start_date);
            }

            if ($request->has('rejected_end_date') && $request->rejected_end_date) {
                $query->where('rejected_proc_at', '<=', $request->rejected_end_date);
            }

            // Sorting
            $sortBy = $request->get('sort_by', 'created_at');
            $sortOrder = $request->get('sort_order', 'desc');
            $query->orderBy($sortBy, $sortOrder);

            // Pagination
            $perPage = $request->get('per_page', 15);
            $materialSum = $query->paginate($perPage);

            return response()->json([
                'data' => MaterialRequestSumResource::collection($materialSum),
                'pagination' => [
                    'current_page' => $materialSum->currentPage(),
                    'last_page' => $materialSum->lastPage(),
                    'per_page' => $materialSum->perPage(),
                    'total' => $materialSum->total(),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error fetching material request summaries: ' . $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'sum' => 'required|array|min:1',
                'sum.*' => 'exists:material_requests,material_request_id'
            ]);

            // Ambil semua material request yang akan disummarize
            $materialRequests = MaterialRequest::whereIn('material_request_id', $validated['sum'])->get();

            // Cek expired untuk setiap material request
            foreach ($materialRequests as $materialRequest) {
                if ($materialRequest->status !== 'expired' && now()->gt(\Carbon\Carbon::parse($materialRequest->due_date))) {
                    $materialRequest->update(['status' => 'expired']);
                }
                if ($materialRequest->status === 'expired') {
                    return response()->json([
                        'message' => 'Material request ' . $materialRequest->material_request_id . ' sudah expired dan tidak bisa disummarize.'
                    ], 403);
                }
            }


            // Cek apakah ada material request yang sudah memiliki relasi dengan mr sum trans
            $existingMaterialRequests = MRSumTrans::whereIn('material_request_id', $request->sum)
                ->pluck('material_request_id')
                ->toArray();

            if (!empty($existingMaterialRequests)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Some material requests are already summarized',
                    'existing_material_requests' => $existingMaterialRequests,
                    'error' => 'The following material requests are already included in another summary: ' . implode(', ', $existingMaterialRequests)
                ], 422);
            }


            DB::beginTransaction();
            try {
                $user = $request->user();
                if (!$user->canAction('create_material_request_summarize')) {
                    return response()->json(['message' => 'Unauthorized'], 401);
                }
                $materialSum = MaterialRequestSummarize::create([
                    'status' => 'pending',
                    'created_by_id' => $user->employee_id,
                    'created_at' => now()
                ]);

                foreach ($request->sum as $reqSum) {
                    $materialSumTrans = MRSumTrans::create([
                        'material_request_id' => $reqSum,
                        'material_request_sum_id' => $materialSum->material_request_sum_id,
                    ]);

                    $materialRequest = MaterialRequest::where('material_request_id', $reqSum)->first();
                    if ($materialRequest->approved_am_by_id == null) {
                        return response()->json([
                            'message' => "Material request doesn't have approval."
                        ], 400);
                    }

                    $materialRequest->update([
                        'isSubmission' => true,
                        'status' => 'submitted'
                    ]);
                }

                TaskController::createApprovalTask($materialSum, 'Procurement', null, $request->user()->employee_id);

                DB::commit();

                // Notify approvers by role and area (role: approved_proc_material_request_summarize)
                $areaIdForNotification = $materialSum->createdBy ? $materialSum->createdBy->area_id : $user->area_id;

                $approvers = User::whereHas('position.actions', function ($q) {
                    $q->where('roles.role_name', 'approved_proc_material_request_summarize')
                        ->where('position_role_trans.is_allowed', true);
                })->where(function ($q) use ($areaIdForNotification) {
                    // Approvers with Area "All" get all notifications
                    $q->whereHas('area', function ($qa) {
                        $qa->where('area_name', 'All');
                    })->orWhere('area_id', $areaIdForNotification);
                })->get();

                foreach ($approvers as $approver) {
                    $approver->notify(new ApproveNotification(
                        $materialSum,
                        'This material request summary need procurement approval',
                        'Material Request Summary Need Approval',
                        '/api/material-request-sum/' . $materialSum->material_request_sum_id
                    ));
                }

                return response()->json([
                    'message' => "You've been summarize this proposal.",
                    'data' => new MaterialRequestSumResource($materialSum),
                    'total_material_requests' => count($request->sum)
                ]);
            } catch (\Exception $e) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create Summarize: ' . $e->getMessage()
                ], 500);
            }
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to create Summarize: ' . $e->getMessage()
            ], 400);
        }
    }

    public function availableMaterialRequest(Request $request)
    {
        try {
            Log::info('Available Material Request Endpoint Hit');
            $user = $request->user();

            // Get the area_id from user's direct area_id or from store_location->area_id
            $userAreaId = $user->area_id;

            // If user doesn't have direct area_id, get it from store_location
            if (!$userAreaId && $user->store_location_id) {
                $userAreaId = $user->storeLocation->area_id ?? null;
            }

            // Check if user has area with area_name 'All' - if so, show all approved material requests
            $userAreaName = null;
            if ($userAreaId) {
                $userAreaName = $user->area ? $user->area->area_name : null;
            } elseif ($user->store_location_id && $user->storeLocation && $user->storeLocation->area) {
                $userAreaName = $user->storeLocation->area->area_name;
            }

            // Start building the query with eager loading
            $query = MaterialRequest::with([
                'materialRequestDetail.item',
                'createdBy',
                'approvedAreaManagerBy',
                'rejectedBy'
            ])
            ->where('status', 'approved area manager')
            ->where('isSubmission', false)
            ->where('status', '!=', 'expired'); // Tambahkan filter agar tidak tampil expired

            // Debug: Check if there are any material requests that match our criteria
            $matchingCriteria = MaterialRequest::where('status', 'approved area manager')
                ->where('isSubmission', false)
                ->where('status', '!=', 'expired') // Tambahkan filter yang sama
                ->count();
            Log::info('Material Requests matching criteria: ' . $matchingCriteria);

            // Debug: Check all statuses to see what's available
            $allStatuses = MaterialRequest::select('status')->distinct()->pluck('status');
            Log::info('All Material Request Statuses: ' . $allStatuses->toJson());

            // Debug: Check isSubmission values
            $withSubmission = MaterialRequest::where('isSubmission', true)->count();
            $withoutSubmission = MaterialRequest::where('isSubmission', false)->count();
            Log::info('Material Requests with isSubmission=true: ' . $withSubmission);
            Log::info('Material Requests with isSubmission=false: ' . $withoutSubmission);

            // If no data found, return empty result with debug info
            if ($matchingCriteria == 0) {
                Log::info('No material requests found matching criteria. Returning empty result.');
                Log::info('Debug info - All statuses: ' . $allStatuses->toJson());
                Log::info('Debug info - isSubmission true: ' . $withSubmission . ', false: ' . $withoutSubmission);
                return response()->json([
                    'data' => [],
                    'pagination' => [
                        'current_page' => 1,
                        'last_page' => 1,
                        'per_page' => $request->get('per_page', 15),
                        'total' => 0,
                    ],
                    'debug_info' => [
                        'matching_criteria' => $matchingCriteria,
                        'all_statuses' => $allStatuses->toArray(),
                        'isSubmission_true' => $withSubmission,
                        'isSubmission_false' => $withoutSubmission,
                    ]
                ]);
            }

            // If user doesn't have 'All' area, apply area filtering
            if ($userAreaName !== 'All') {
                $query->whereHas('createdBy', function ($subQuery) use ($userAreaId) {
                    $subQuery->where(function ($areaQuery) use ($userAreaId) {
                        // Check if created_by user has direct area_id that matches
                        $areaQuery->where('area_id', $userAreaId)
                            // Or check if created_by user has store_location with matching area_id
                            ->orWhereHas('storeLocation', function ($storeQuery) use ($userAreaId) {
                                $storeQuery->where('area_id', $userAreaId);
                            });
                    });
                });
            }

            // Apply search filter if provided
            if ($request->has('search') && $request->search) {
                $search = $request->search;
                $query->where(function ($searchQuery) use ($search) {
                    $searchQuery->where('material_request_id', 'like', '%' . $search . '%')
                        ->orWhere('reason', 'like', '%' . $search . '%')
                        ->orWhereHas('createdBy', function ($userQuery) use ($search) {
                            $userQuery->where('full_name', 'like', '%' . $search . '%');
                        });
                });
            }

            // Apply date range filter if provided
            if ($request->has('start_date') && $request->start_date) {
                $query->where('requested_date', '>=', $request->start_date);
            }

            if ($request->has('end_date') && $request->end_date) {
                $query->where('requested_date', '<=', $request->end_date);
            }

            // Apply status filter if provided
            if ($request->has('status') && $request->status) {
                $query->where('status', $request->status);
            }

            // Apply sorting
            $sortBy = $request->get('sort_by', 'created_at');
            $sortOrder = $request->get('sort_order', 'desc');
            $query->orderBy($sortBy, $sortOrder);

            // Apply pagination
            $perPage = $request->get('per_page', 15);
            $materialRequest = $query->paginate($perPage);

            // Debug: Log the result
            Log::info('Available Material Request Result: ' . $materialRequest->total() . ' records found');

            return response()->json([
                'data' => MaterialRequestResource::collection($materialRequest),
                'pagination' => [
                    'current_page' => $materialRequest->currentPage(),
                    'last_page' => $materialRequest->lastPage(),
                    'per_page' => $materialRequest->perPage(),
                    'total' => $materialRequest->total(),
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Available Material Request Error: ' . $e->getMessage());
            Log::error('Available Material Request Stack Trace: ' . $e->getTraceAsString());
            return response()->json([
                'message' => 'Failed to load available material requests: ' . $e->getMessage()
            ], 500);
        }
    }

    public function show($material_request_sum_id)
    {
        $materialSum = MaterialRequestSummarize::with([
            'materialRequestSumTrans.materialRequest.createdBy',
            'materialRequestSumTrans.materialRequest.materialRequestDetail.item',
            'approvedProcBy',
            'rejectedProcBy',
            'createdBy'
        ])->findOrFail($material_request_sum_id);

        return response()->json([
            'data' => new MaterialRequestSumResource($materialSum)
        ]);
    }

    public function update(Request $request, $material_request_sum_id)
    {
        $request->validate([
            'sum' => 'required|array|min:1',
            'sum.*' => 'exists:material_requests,material_request_id'
        ]);

        $user = $request->user();
        if (!$user->canAction('edit_material_request_summarize')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $materialSum = MaterialRequestSummarize::findOrFail($material_request_sum_id);
        if ($materialSum->status != 'pending') {
            return response()->json([
                'message' => 'Cannot update processed material request summary'
            ], 422);
        }

        // Ambil material request yang sebelumnya terkait dengan summary ini
        $previousMaterialRequests = MRSumTrans::where('material_request_sum_id', $material_request_sum_id)
            ->pluck('material_request_id')
            ->toArray();

        // Material request yang baru dikirim
        $newMaterialRequests = $request->sum;

        // Cek apakah ada material request baru yang sudah memiliki relasi dengan mr sum trans (selain yang sebelumnya)
        $newMaterialRequestsToCheck = array_diff($newMaterialRequests, $previousMaterialRequests);

        if (!empty($newMaterialRequestsToCheck)) {
            $existingMaterialRequests = MRSumTrans::whereIn('material_request_id', $newMaterialRequestsToCheck)
                ->pluck('material_request_id')
                ->toArray();

            if (!empty($existingMaterialRequests)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Some material requests are already summarized in another summary',
                    'existing_material_requests' => $existingMaterialRequests,
                    'error' => 'The following material requests are already included in another summary: ' . implode(', ', $existingMaterialRequests)
                ], 422);
            }
        }

        $materialSum->update([
            'updated_at' => now()
        ]);

        // Material request yang dihilangkan (ada di previous tapi tidak ada di new)
        $removedMaterialRequests = array_diff($previousMaterialRequests, $newMaterialRequests);

        // Set isSubmission = false untuk material request yang dihilangkan
        foreach ($removedMaterialRequests as $removedId) {
            MaterialRequest::where('material_request_id', $removedId)
                ->update([
                    'isSubmission' => false,
                    'status' => 'approved area manager'
                ]);
        }

        // Hapus semua relasi lama
        MRSumTrans::where('material_request_sum_id', $material_request_sum_id)->delete();

        // Buat relasi baru dan set isSubmission = true
        foreach ($newMaterialRequests as $reqSum) {
            MRSumTrans::create([
                'material_request_id' => $reqSum,
                'material_request_sum_id' => $materialSum->material_request_sum_id,
            ]);

            // Update isSubmission menjadi true untuk material request yang baru ditambahkan
            $materialRequest = MaterialRequest::where('material_request_id', $reqSum)->first();
            if ($materialRequest) {
                $materialRequest->update([
                    'isSubmission' => true,
                    'status' => 'submitted'
                ]);
            }
        }

        return response()->json([
            'data' => new MaterialRequestSumResource($materialSum),
            'removed_material_requests' => $removedMaterialRequests,
            'added_material_requests' => $newMaterialRequestsToCheck,
            'message' => 'Material request summary updated successfully'
        ]);
    }

    public function destroy(Request $request, $material_request_sum_id)
    {
        $user = $request->user();
        if (!$user->canAction('delete_material_request_summarize')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        DB::beginTransaction();
        try {
            $materialSum = MaterialRequestSummarize::findOrFail($material_request_sum_id);
            if ($materialSum->status != 'pending') {
                return response()->json([
                    'message' => 'Cannot delete processed material request summary'
                ], 422);
            }

            // Ambil semua material request yang terkait dengan summary ini
            $relatedMaterialRequests = MRSumTrans::where('material_request_sum_id', $material_request_sum_id)
                ->pluck('material_request_id')
                ->toArray();

            // Update isSubmission menjadi false untuk semua material request yang terkait
            foreach ($relatedMaterialRequests as $materialRequestId) {
                MaterialRequest::where('material_request_id', $materialRequestId)
                    ->update(['isSubmission' => false, 'status' => 'approved area manager']);
            }

            // Hapus semua relasi trans
            MRSumTrans::where('material_request_sum_id', $material_request_sum_id)->delete();

            // Hapus summary
            $materialSum->delete();

            DB::commit();

            return response()->json([
                'message' => 'Material request summary deleted successfully',
                'affected_material_requests' => $relatedMaterialRequests,
                'total_affected' => count($relatedMaterialRequests)
            ]);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete material request summary: ' . $e->getMessage()
            ], 500);
        }
    }

    public function approveProc(Request $request, $material_request_sum_id)
    {
        $user = $request->user();
        if (!$user->canAction('approved_proc_material_request_summarize')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }
        $materialSum = MaterialRequestSummarize::findOrFail($material_request_sum_id);
        if ($materialSum->approved_proc_by_id != null || $materialSum->approved_proc_at != null) {
            return response()->json([
                'message' => 'This proposal has approved.'
            ], 422);
        }
        if ($materialSum->rejected_proc_by_id != null || $materialSum->rejected_proc_at != null) {
            return response()->json([
                'message' => 'This proposal has rejected.'
            ], 422);
        }

        $materialSum->update([
            'approved_proc_by_id' => $user->employee_id,
            'approved_proc_at' => now(),
            'status' => 'approved proc'
        ]);

        // Notify the user who created the transfer out
        if ($materialSum->createdBy) {
            $materialSum->createdBy->notify(new ApproveNotification(
                $materialSum,
                'Your material request summary has been approved by Area Manager',
                'Material Request Summary Approved',
                '/api/material-request-sum/' . $materialSum->material_request_sum_id,
                ['approver_name' => $user->full_name, 'approval_level' => 'Area Manager'],
            ));
        }

        // Hapus task approval untuk Procurement
        TaskController::removeApprovalTask($materialSum, 'Procurement');

        return response()->json([
            'message' => "You've been approved this proposal",
            'data' => new MaterialRequestSumResource($materialSum)
        ]);
    }

    public function rejectedProc(Request $request, $material_request_sum_id)
    {
        $request->validate([
            'rejected_remarks' => 'required|string'
        ]);

        $user = $request->user();
        if (!$user->canAction('rejected_proc_material_request_summarize')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $materialSum = MaterialRequestSummarize::findOrFail($material_request_sum_id);
        if ($materialSum->approved_proc_by_id != null || $materialSum->approved_proc_at != null) {
            return response()->json([
                'message' => 'This proposal has approved.'
            ], 422);
        }
        if ($materialSum->rejected_proc_by_id != null || $materialSum->rejected_proc_at != null) {
            return response()->json([
                'message' => 'This proposal has rejected.'
            ], 422);
        }

        $materialSum->update([
            'rejected_proc_by_id' => $user->employee_id,
            'rejected_proc_at' => now(),
            'rejected_remarks' => $request->rejected_remarks,
            'status' => 'rejected'
        ]);

        $materialRequestId = MRSumTrans::where('material_request_sum_id', $materialSum->material_request_sum_id)->pluck('material_request_id')->toArray();
        if (!empty($materialRequestId)) {
            MaterialRequest::whereIn('material_request_id', $materialRequestId)->update([
                'isSubmission' => false,
                'status' => 'approved area manager'
            ]);
        }

        // Hapus task approval untuk Procurement
        TaskController::removeApprovalTask($materialSum, 'Procurement');

        if ($materialSum->createdBy) {
            $materialSum->createdBy->notify(new RejectNotification(
                $materialSum,
                'Your material request summary has been rejected by Procurement',
                'Material Request Summary Rejected',
                '/api/material-request-sum/' . $materialSum->material_request_sum_id,
                ['rejected_by_name' => $user->full_name, 'rejected_level' => 'Procurement']
            ));
        }

        return response()->json([
            'message' => "You've been rejected this proposal",
            'data' => new MaterialRequestSumResource($materialSum)
        ]);
    }
}
