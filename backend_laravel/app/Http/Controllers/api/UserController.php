<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Requests\ChangePasswordRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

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

    /**
     * Get user profile detail by employee_id
     */
    public function show($employee_id)
    {
        try {
            $user = User::where('employee_id', $employee_id)->first();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'User profile retrieved successfully',
                'data' => new UserResource($user)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve user profile: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update current user's own profile
     */
    public function updateProfile(UpdateProfileRequest $request)
    {
        try {
            $user = $request->user();
            $data = $request->validated();

            // Only update fields that are provided
            $updateData = [];
            foreach ($data as $key => $value) {
                if ($request->has($key)) {
                    $updateData[$key] = $value;
                }
            }

            // Add updated_at timestamp
            $updateData['updated_at'] = now();

            $user->update($updateData);

            return response()->json([
                'success' => true,
                'message' => 'Profile updated successfully',
                'data' => new UserResource($user)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update profile: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Change current user's own password
     */
    public function changePassword(ChangePasswordRequest $request)
    {
        try {
            $user = $request->user();

            // Update password
            $user->update([
                'password' => Hash::make($request->new_password),
                'updated_at' => now()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Password changed successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to change password: ' . $e->getMessage()
            ], 500);
        }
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
}
