<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Requests\ChangePasswordRequest;
use App\Models\StoreLocation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Notifications\ApproveNotification;

class UserController extends Controller
{
    public function getUser(Request $request)
    {
        $query = User::with(['position', 'storeLocation', 'area']);

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('employee_id', 'like', '%' . $search . '%')
                    ->orWhere('full_name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhere('phone_number', 'like', '%' . $search . '%')
                    ->orWhereHas('position', function ($positionQuery) use ($search) {
                        $positionQuery->where('position_name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('area', function ($areaQuery) use ($search) {
                        $areaQuery->where('area_name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('storeLocation', function ($storeQuery) use ($search) {
                        $storeQuery->where('store_location_name', 'like', '%' . $search . '%');
                    });
            });
        }

        // Filter by position_id
        if ($request->has('position_id') && $request->position_id) {
            $query->where('position_id', $request->position_id);
        }

        // Filter by area_id
        if ($request->has('area_id') && $request->area_id) {
            $query->where('area_id', $request->area_id);
        }

        // Filter by store_location_id
        if ($request->has('store_location_id') && $request->store_location_id) {
            $query->where('store_location_id', $request->store_location_id);
        }

        // Filter by isActive
        if ($request->has('isActive') && $request->isActive !== '') {
            $query->where('isActive', $request->isActive);
        }

        // Filter by approval status
        if ($request->has('approved_id') && $request->approved_id !== '') {
            if ($request->approved_id === 'null') {
                $query->whereNull('approved_id');
            } else {
                $query->where('approved_id', $request->approved_id);
            }
        }

        // Filter by created date range
        if ($request->has('start_date') && $request->start_date) {
            $query->where('created_at', '>=', $request->start_date);
        }

        if ($request->has('end_date') && $request->end_date) {
            $query->where('created_at', '<=', $request->end_date);
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $users = $query->paginate($perPage);

        return response()->json([
            'data' => UserResource::collection($users),
            'pagination' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ]
        ]);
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

        // Load the user with relationships
        $user = User::with(['position', 'storeLocation', 'area'])
            ->where('employee_id', $user->employee_id)
            ->first();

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
            $user = User::with(['position', 'storeLocation', 'area'])
                ->where('employee_id', $employee_id)
                ->first();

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

    /**
     * Update user data by admin
     */
    public function updateUserData(Request $request, $employee_id)
    {
        try {
            $request->validate([
                'position_id' => 'nullable|exists:positions,position_id',
                'area_id' => 'nullable|exists:area,area_id',
                'store_location_id' => 'nullable|exists:store_location,store_location_id'
            ]);

            $user = User::where('employee_id', $employee_id)->firstOrFail();
            $adminUser = $request->user();

            // Check if admin has permission to update user data
            if (!$adminUser->canAction('approve_user')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized to update user data'
                ], 401);
            }

            $updateData = [];

            if ($request->has('position_id')) {
                $updateData['position_id'] = $request->position_id;
            }
            if ($request->has('area_id')) {
                $updateData['area_id'] = $request->area_id;
            }
            if ($request->has('store_location_id')) {
                $updateData['store_location_id'] = $request->store_location_id;
            }

            if (empty($updateData)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No data provided for update'
                ], 400);
            }

            $updateData['updated_at'] = now();
            $user->update($updateData);

            // Reload user with relationships
            $user = User::with(['position', 'storeLocation', 'area'])
                ->where('employee_id', $employee_id)
                ->first();

            return response()->json([
                'success' => true,
                'message' => 'User data updated successfully',
                'data' => new UserResource($user)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update user data: ' . $e->getMessage()
            ], 500);
        }
    }

    public function approveUser(Request $request, $employee_id)
    {
        $request->validate([
            'position_id' => 'required|exists:positions,position_id',
            'area_id' => 'required|exists:area,area_id',
            'store_location_id' => 'nullable|exists:store_location,store_location_id'
        ]);
        $user = User::where('employee_id', $employee_id)->firstOrFail();
        $userApprover = $request->user();

        if (!$userApprover->canAction('approved_user')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        if ($request->has('store_location_id')) {
            $storeLocation = StoreLocation::where('store_location_id', $request->store_location_id)->first();
            if ($request->area_id !== $storeLocation->area_id) {
                return response()->json([
                    'message' => 'Area did not match.'
                ], 400);
            }
        }

        if ($user->approved_id != null) {
            return response()->json([
                'message' => 'This user already have approval.'
            ], 400);
        }

        $user->update([
            'approved_id' => $userApprover->employee_id,
            'approved_at' => now(),
            'position_id' => $request->position_id,
            'area_id' => $request->area_id,
            'store_location_id' => $request->store_location_id ?? null,
            'isActive' => true
        ]);

        return response()->json([
            'message' => "You've been approved this user.",
            'data' => new UserResource($user)
        ]);
    }

    public function rejected(Request $request, $employee_id)
    {
        $userApprover = $request->user();
        if (!$userApprover->canAction('rejected_user')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $user = User::findOrFail($employee_id);
        if ($user->approved_id != null) {
            return response()->json([
                'message' => 'This user has been approved.'
            ]);
        }

        $user->delete();
        return response()->json([
            'message' => 'You rejected this user.'
        ]);
    }

    public function deactivate(Request $request, $employee_id)
    {
        $userApprover = $request->user();
        if (!$userApprover->canAction('deactivate_user')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $user = User::findOrFail($employee_id);
        if ($user->approved_id != null && !$user->isActive) {
            return response()->json([
                'success' => false,
                'message' => 'This user already InActive.'
            ]);
        }

        $user->update([
            'isActive' => false
        ]);

        return response()->json([
            'message' => "You've been inActive this user.",
            'data' => new UserResource($user)
        ]);
    }
}
