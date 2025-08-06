<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    public function getUser()
    {
        return UserResource::collection(User::all());
    }


    public function getCurrentUser(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated'
            ], 401);
        }

        return response()->json([
            'success' => true,
            'message' => 'User data retrieved successfully',
            'data' => new UserResource($user)
        ]);
    }

    public function approveUser(Request $request, $employee_id)
    {
        $user = User::where('employee_id', $employee_id)->firstOrFail();

        $userApprover = $request->user();

        if ($userApprover->position_id != "PST-001") {
            return response()->json([
                'message' => 'Unauthorized'
            ], 401);
        }

        $user->update([
            'approved_id' => $userApprover->employee_id,
            'approved_at' => now(),
            'isActive' => true
        ]);

        return response()->json([
            'message' => "You've been approved this user.",
            'data' => new UserResource($user)
        ]);
    }

    public function show($employee_id) {}
}
