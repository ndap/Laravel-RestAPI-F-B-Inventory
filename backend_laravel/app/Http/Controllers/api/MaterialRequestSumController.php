<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MaterialRequestSumResource;
use App\Models\MaterialRequest;
use App\Models\MaterialRequestSummarize;
use App\Models\MRSumTrans;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MaterialRequestSumController extends Controller
{
    public function index()
    {
        $materialSum = MaterialRequestSummarize::all();
        return response()->json([
            'data' => MaterialRequestSumResource::collection($materialSum)
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'sum' => 'required|array|min:1',
            'sum.*' => 'exists:material_requests,material_request_id'
        ]);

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
            $materialSum = MaterialRequestSummarize::create([
                'status' => 'Pending',
                'created_by_id' => $user->employee_id,
                'created_at' => now()
            ]);

            foreach ($request->sum as $reqSum) {
                $materialSumTrans = MRSumTrans::create([
                    'material_request_id' => $reqSum,
                    'material_request_sum_id' => $materialSum->material_request_sum_id,
                ]);

                $materialRequest = MaterialRequest::where('material_request_id', $reqSum)->first();
                $materialRequest->update([
                    'isSubmission' => true
                ]);
            }

            DB::commit();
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
    }

    public function show($material_request_sum_id)
    {
        $materialSum = MaterialRequestSummarize::findOrFail($material_request_sum_id);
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
        $materialSum = MaterialRequestSummarize::findOrFail($material_request_sum_id);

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
                ->update(['isSubmission' => false]);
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
            MaterialRequest::where('material_request_id', $reqSum)
                ->update(['isSubmission' => true]);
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
        DB::beginTransaction();
        try {
            $materialSum = MaterialRequestSummarize::findOrFail($material_request_sum_id);

            // Ambil semua material request yang terkait dengan summary ini
            $relatedMaterialRequests = MRSumTrans::where('material_request_sum_id', $material_request_sum_id)
                ->pluck('material_request_id')
                ->toArray();

            // Update isSubmission menjadi false untuk semua material request yang terkait
            foreach ($relatedMaterialRequests as $materialRequestId) {
                MaterialRequest::where('material_request_id', $materialRequestId)
                    ->update(['isSubmission' => false]);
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
        $materialSum = MaterialRequestSummarize::findOrFail($material_request_sum_id);

        $materialSum->update([
            'approved_proc_by_id' => $user->employee_id,
            'approved_proc_at' => now(),
            'status' => 'approved proc'
        ]);

        return response()->json([
            'message' => "You've been approved this proposal",
            'data' => new MaterialRequestSumResource($materialSum)
        ]);
    }

    public function rejectedProc(Request $request, $material_request_sum_id)
    {
        $request->validate([
            'rejected_remarks' => 'required'
        ]);

        $materialSum = MaterialRequestSummarize::findOrFail($material_request_sum_id);
        $materialSum->update([
            'rejected_proc_at' => now(),
            'rejected_remarks' => $request->rejected_remarks
        ]);

        return response()->json([
            'message' => "You've been rejected this proposal",
            'data' => new MaterialRequestSumResource($materialSum)
        ]);
    }
}
