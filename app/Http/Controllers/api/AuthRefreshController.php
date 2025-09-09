<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * AuthRefreshController handles token refresh operations
 */
class AuthRefreshController extends Controller
{
    /**
     * Refresh authentication token
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function refresh(Request $request)
    {
        try {
            $user = $request->user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Check if user is still active
            if (!$user->isActive) {
                return response()->json([
                    'success' => false,
                    'message' => 'User account is not active'
                ], 403);
            }

            // Revoke current token
            $request->user()->currentAccessToken()->delete();

            // Create new token
            $token = $user->createToken('auth_token')->plainTextToken;

            // Load user with relationships for response
            $userWithRelations = User::with(['position', 'storeLocation', 'area'])
                ->where('employee_id', $user->employee_id)
                ->first();

            return response()->json([
                'success' => true,
                'message' => 'Token refreshed successfully',
                'token' => $token,
                'user' => new UserResource($userWithRelations),
                'expires_at' => now()->addHours(24)->toISOString(), // Optional: add expiration info
            ]);
        } catch (\Exception $e) {
            Log::error('Token refresh error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to refresh token'
            ], 500);
        }
    }

    /**
     * Validate current token
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function validate(Request $request)
    {
        try {
            $user = $request->user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token is invalid'
                ], 401);
            }

            // Check if user is still active
            if (!$user->isActive) {
                return response()->json([
                    'success' => false,
                    'message' => 'User account is not active'
                ], 403);
            }

            return response()->json([
                'success' => true,
                'message' => 'Token is valid',
                'user' => new UserResource($user),
            ]);
        } catch (\Exception $e) {
            Log::error('Token validation error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Token validation failed'
            ], 500);
        }
    }

    /**
     * Get token information
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function info(Request $request)
    {
        try {
            $user = $request->user();
            $token = $request->user()->currentAccessToken();

            if (!$user || !$token) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token not found'
                ], 401);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'token_name' => $token->name,
                    'created_at' => $token->created_at->toISOString(),
                    'last_used_at' => $token->last_used_at?->toISOString(),
                    'abilities' => $token->abilities,
                    'user' => new UserResource($user),
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Token info error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to get token information'
            ], 500);
        }
    }
}
