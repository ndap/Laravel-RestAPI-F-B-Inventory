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
     * @return \Illuminate\Http\JsonResponse
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'employee_id' => 'required|string|unique:users,employee_id',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'phone' => 'nullable|string|max:20',
            'photo_profile' => 'nullable|string|max:255',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $validated['isActive'] = false;

        try {
            $user = User::create($validated);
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

        $login = trim($request->input('login'));
        $password = $request->input('password');
        $remember = $request->boolean('remember', false);

        // Find user by employee_id, email, or phone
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

        // Check if user is approved
        if ($user->approved_id != null && $user->isActive == false) {
            return response()->json([
                'success' => false,
                'message' => 'Anda bukan lagi bagian dari perusahaan.'
            ], 403);
        }

        // Check if user is active
        if (!$user->isActive) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda belum memiliki approval.'
            ], 403);
        }

        // Generate token
        $tokenName = $remember ? 'auth_token_remember' : 'auth_token';
        $token = $user->createToken($tokenName)->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil',
            'user' => new UserResource($user),
            'token' => $token,
            'remember' => $remember
        ]);
    }

    /**
     * Get current user profile
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getProfile(Request $request)
    {
        try {
            $user = $request->user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Load user with all necessary relationships
            $userWithRelations = User::with(['position', 'storeLocation', 'area'])
                ->where('employee_id', $user->employee_id)
                ->first();

            return response()->json([
                'success' => true,
                'message' => 'Profile retrieved successfully',
                'data' => new UserResource($userWithRelations)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get profile: ' . $e->getMessage()
            ], 500);
        }
    }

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

            // Revoke all tokens for the current user login
            $user->tokens()->delete();

            return response()->json([
                'success' => true,
                'message' => 'Logged out successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to logout: ' . $e->getMessage()
            ], 500);
        }
    }
}
