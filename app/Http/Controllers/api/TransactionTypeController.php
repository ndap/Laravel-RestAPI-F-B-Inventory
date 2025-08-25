<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionTypeResource;
use App\Models\TransactionType;
use Illuminate\Http\Request;

class TransactionTypeController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if (!$user->canAction('transaction_type_view')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $types = TransactionType::all();
        return TransactionTypeResource::collection($types);
    }

    public function show(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('transaction_type_view')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $type = TransactionType::findOrFail($id);
        return new TransactionTypeResource($type);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user->canAction('transaction_type_manage')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $validated = $request->validate([
            'transaction_type_name' => 'required|string|unique:transaction_types,transaction_type_name',
        ]);

        $type = TransactionType::create([
            'transaction_type_name' => $request->transaction_type_name,
        ]);

        return response()->json([
            'message' => 'Transaction type created',
            'data' => new TransactionTypeResource($type)
        ]);
    }

    public function update(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('transaction_type_manage')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $type = TransactionType::findOrFail($id);

        $validated = $request->validate([
            'transaction_type_name' => 'required|string|unique:transaction_types,transaction_type_name,' . $type->transaction_type_id . ',transaction_type_id',
        ]);

        $type->transaction_type_name = $request->transaction_type_name;
        $type->save();

        return response()->json([
            'message' => 'Transaction type updated',
            'data' => new TransactionTypeResource($type)
        ]);
    }
}
