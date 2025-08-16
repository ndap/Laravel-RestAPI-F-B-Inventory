<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ProfileImageController extends Controller
{
    /**
     * Update profile image
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateProfileImage(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'photo_profile' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $user = $request->user();
            
            // Delete old photo if exists
            if ($user->photo_profile) {
                try {
                    Storage::disk('public')->delete($user->photo_profile);
                } catch (\Exception $e) {
                    Log::warning('Failed to delete old profile image: ' . $e->getMessage());
                }
            }
            
            $file = $request->file('photo_profile');
            $filename = 'profile_' . $user->employee_id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('profile-photos', $filename, 'public');
            
            $user->update(['photo_profile' => $path]);

            // Load user with relationships
            $userWithRelations = User::with(['position', 'storeLocation', 'area'])
                                   ->where('employee_id', $user->employee_id)
                                   ->first();

            return response()->json([
                'success' => true,
                'message' => 'Profile image updated successfully',
                'data' => new UserResource($userWithRelations)
            ]);
        } catch (\Exception $e) {
            Log::error('Profile image update failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to update profile image: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete profile image
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteProfileImage(Request $request)
    {
        try {
            $user = $request->user();
            
            if ($user->photo_profile) {
                try {
                    Storage::disk('public')->delete($user->photo_profile);
                    $user->update(['photo_profile' => null]);
                    
                    // Load user with relationships
                    $userWithRelations = User::with(['position', 'storeLocation', 'area'])
                                           ->where('employee_id', $user->employee_id)
                                           ->first();
                    
                    return response()->json([
                        'success' => true,
                        'message' => 'Profile image deleted successfully',
                        'data' => new UserResource($userWithRelations)
                    ]);
                } catch (\Exception $e) {
                    Log::error('Failed to delete profile image: ' . $e->getMessage());
                    return response()->json([
                        'success' => false,
                        'message' => 'Failed to delete profile image'
                    ], 500);
                }
            }
            
            return response()->json([
                'success' => false,
                'message' => 'No profile image to delete'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Delete profile image failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete profile image: ' . $e->getMessage()
            ], 500);
        }
    }
}
