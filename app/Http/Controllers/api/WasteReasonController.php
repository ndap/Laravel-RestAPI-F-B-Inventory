<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\WasteReasonResource;
use App\Models\WasteReason;
use Illuminate\Http\Request;

class WasteReasonController extends Controller
{
    public function index()
    {
        $reasons = WasteReason::with(['createdBy', 'updatedBy'])->get();
        return WasteReasonResource::collection($reasons);
    }

    public function show($id)
    {
        $reason = WasteReason::with(['createdBy', 'updatedBy'])->findOrFail($id);
        return new WasteReasonResource($reason);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'waste_name' => 'required|string',
            'isActive' => 'boolean'
        ]);

        $reason = WasteReason::create([
            'waste_name' => $request->waste_name,
            'created_by_id' => $user->employee_id,
            'created_at' => now(),
            'isActive' => $request->input('isActive', true),
        ]);

        return response()->json([
            'message' => 'Waste reason created',
            'data' => new WasteReasonResource($reason->fresh(['createdBy']))
        ]);
    }

    public function update(Request $request, $id)
    {
        $user = $request->user();

        $validated = $request->validate([
            'waste_name' => 'sometimes|string',
            'isActive' => 'sometimes|boolean'
        ]);

        $reason = WasteReason::findOrFail($id);

        if ($request->has('waste_name')) $reason->waste_name = $request->waste_name;
        if ($request->has('isActive')) $reason->isActive = $request->isActive;
        $reason->updated_by_id = $user->employee_id;
        $reason->updated_at = now();
        $reason->save();

        return response()->json([
            'message' => 'Waste reason updated',
            'data' => new WasteReasonResource($reason->fresh(['createdBy', 'updatedBy']))
        ]);
    }

    public function destroy($id)
    {
        $reason = WasteReason::findOrFail($id);
        $reason->delete();
        return response()->json(['message' => 'Waste reason deleted']);
    }
}
