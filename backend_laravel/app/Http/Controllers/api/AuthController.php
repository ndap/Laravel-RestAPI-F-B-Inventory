<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterUserRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\Area;
use App\Models\Position;
use App\Models\StoreLocation;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

/**
 * AuthController handles user authentication and profile management
 */
class AuthController extends Controller
{
    /**
     * Register a new user
     * 
     * @param RegisterUserRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function register(RegisterUserRequest $request)
    {
        $data = $request->validated();

        // Map position string to position_id
        if (isset($data['position'])) {
            $position = Position::where('position_name', $data['position'])->first();
            if ($position) {
                $data['position_id'] = $position->position_id;
            }
            unset($data['position']); // Remove position string from data
        }

        // Map store location string to store_location_id
        if (isset($data['store_location']) && !empty($data['store_location'])) {
            $storeLocation = StoreLocation::where('store_name', $data['store_location'])->first();
            if ($storeLocation) {
                $data['store_location_id'] = $storeLocation->store_location_id;
            }
            unset($data['store_location']); // Remove store_location string from data
        }

        // Map area string to area_id
        if (isset($data['area']) && !empty($data['area'])) {
            $area = Area::where('area_name', $data['area'])->first();
            if ($area) {
                $data['area_id'] = $area->area_id;
            }
            unset($data['area']); // Remove area string from data
        }

        $data['password'] = Hash::make($data['password']);
        $data['isActive'] = false;

        try {
            $user = User::create($data);
            return response()->json([
                'success' => true,
                'message' => 'Registration successful',
                'data' => new UserResource($user)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Registration failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * User login
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(Request $request)
    {
        $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
            'remember' => 'sometimes|boolean'
        ]);

        $login = $request->input('login');
        $password = $request->input('password');
        $remember = $request->boolean('remember', false);

        // Cari user berdasarkan employee_id, email, atau phone
        $user = User::where('employee_id', $login)
            ->orWhere('email', $login)
            ->orWhere('phone', $login)
            ->first();

        if (!$user || !Hash::check($password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Login gagal. Data tidak cocok.'
            ], 401);
        }

        // Check if user is active
        if (!$user->isActive) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda masih menunggu persetujuan.',
                'user_status' => 'pending'
            ], 403);
        }

        // Generate token (Laravel Sanctum)
        $tokenName = $remember ? 'auth_token_remember' : 'auth_token';
        $token = $user->createToken($tokenName)->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil',
            'user' => new UserResource($user),
            'token' => $token,
            'remember' => $remember,
            'user_status' => 'approved'
        ]);
    }

<<<<<<< HEAD
    /**
     * Get current authenticated user profile
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getProfile(Request $request)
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
            'message' => 'Profile retrieved successfully',
            'data' => new UserResource($user)
        ]);
    }

    /**
     * Update user profile including photo
     * 
     * @param UpdateProfileRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateProfile(UpdateProfileRequest $request)
    {
        try {
            $user = $request->user();
            $data = $request->validated();

            // Handle photo_profile upload
            if ($request->hasFile('photo_profile')) {
                // Delete old photo if exists
                if ($user->photo_profile) {
                    Storage::disk('public')->delete($user->photo_profile);
                }
                
                $file = $request->file('photo_profile');
                $filename = 'profile_' . $user->employee_id . '_' . time() . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('profile-photos', $filename, 'public');
                $data['photo_profile'] = $path;
            }

            $data['updated_at'] = now();
            $user->update($data);

            return response()->json([
                'success' => true,
                'message' => 'Profile updated successfully',
                'data' => new UserResource($user->fresh())
=======
    public function logout(Request $request)
    {
        try {
            $user = $request->user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Revoke all tokens for the current user
            $user->tokens()->delete();

            return response()->json([
                'success' => true,
                'message' => 'Logged out successfully'
>>>>>>> 945b3dc77f0b6013029d59784cd89cd48fc0872d
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
<<<<<<< HEAD
                'message' => 'Failed to update profile: ' . $e->getMessage()
=======
                'message' => 'Failed to logout: ' . $e->getMessage()
>>>>>>> 945b3dc77f0b6013029d59784cd89cd48fc0872d
            ], 500);
        }
    }
}
