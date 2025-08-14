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
use Illuminate\Support\Facades\Storage;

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

            // Handle photo_profile upload (jika ada file)
            if ($request->hasFile('photo_profile')) {
                // Hapus file lama jika ada dan bukan null
                if ($user->photo_profile) {
                    Storage::disk('public')->delete($user->photo_profile);
                }
                $file = $request->file('photo_profile');
                $filename = 'profile_' . $user->employee_id . '_' . time() . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('profile-photos', $filename, 'public');
                $data['photo_profile'] = $path;
            }

            // Tambahkan updated_at
            $data['updated_at'] = now();

            $user->update($data);

            return response()->json([
                'success' => true,
                'message' => 'Profile updated successfully',
                'data' => new UserResource($user->fresh())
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

        if (!$userApprover->canAction('approve_user')) {
            return response()->json(['message' => 'Unauthorized'], 401);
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

    /**
     * Logout user and revoke all tokens
     */
    public function logout(Request $request)
    {
        try {
            $user = $request->user();
            
            if ($user) {
                // Revoke all tokens for the user
                $user->tokens()->delete();
                
                return response()->json([
                    'success' => true,
                    'message' => 'Logged out successfully'
                ]);
            }
            
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated'
            ], 401);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to logout: ' . $e->getMessage()
            ], 500);
        }
    }
}
