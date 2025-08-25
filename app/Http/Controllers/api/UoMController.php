<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UoMResource;
use App\Models\UoM;
use Illuminate\Http\Request;

class UoMController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if (!$user->canAction('uom_view')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $uoms = UoM::all();
        return UoMResource::collection($uoms);
    }

    public function show(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('uom_view')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $uom = UoM::findOrFail($id);
        return new UoMResource($uom);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user->canAction('uom_manage')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $validated = $request->validate([
            'uom_name' => 'required|string|unique:uom_s,uom_name',
        ]);

        $uom = UoM::create([
            'uom_name' => $request->uom_name,
        ]);

        return response()->json([
            'message' => 'UoM created',
            'data' => new UoMResource($uom)
        ]);
    }

    public function update(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('uom_manage')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $uom = UoM::findOrFail($id);

        $validated = $request->validate([
            'uom_name' => 'required|string|unique:uom_s,uom_name,' . $uom->uom_id . ',uom_id',
        ]);

        $uom->uom_name = $request->uom_name;
        $uom->save();

        return response()->json([
            'message' => 'UoM updated',
            'data' => new UoMResource($uom)
        ]);
    }
}
