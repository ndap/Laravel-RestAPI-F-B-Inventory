<?php

namespace App\Http\Controllers;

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
            'data' => $materialSum
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'sum' => 'required|array|min:1',
            'sum.*' => 'exists:material_requests,material_request_id'
        ]);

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
                'data' => $materialSum,
                'MR' => $materialRequest
            ]);
        } catch (\Exception $e) {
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
            'data' => $materialSum
        ]);
    }
}
