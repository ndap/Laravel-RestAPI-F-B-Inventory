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
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;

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
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'full_name' => 'sometimes|string|max:255',
            'email' => [
                'sometimes',
                'email',
                Rule::unique('users', 'email')->ignore($user->employee_id, 'employee_id')
            ],
            'phone' => 'sometimes|nullable|string|max:20',
            'photo_profile' => [
                'sometimes',
                function ($attribute, $value, $fail) use ($request) {
                    if ($request->hasFile('photo_profile')) {
                        $file = $request->file('photo_profile');
                        if (!$file->isValid() || !in_array($file->extension(), ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                            $fail('Photo profile harus berupa file gambar (jpg, jpeg, png, webp, gif).');
                        }
                        if ($file->getSize() > 5 * 1024 * 1024) {
                            $fail('Photo profile maksimal 5MB.');
                        }
                    } else if (!is_null($value) && !is_string($value)) {
                        $fail('Photo profile harus berupa file gambar.');
                    }
                }
            ],
        ], [
            'full_name.string' => 'Nama lengkap harus berupa teks.',
            'full_name.max' => 'Nama lengkap maksimal 255 karakter.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan oleh user lain.',
            'phone.string' => 'Nomor telepon harus berupa teks.',
            'phone.max' => 'Nomor telepon maksimal 20 karakter.',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $validated = $validator->validated();

        // Proses update profile user
        $user->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Profile updated',
            'data' => new UserResource($user)
        ]);
    }

    /**
     * Change current user's own password
     */
    public function changePassword(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|different:current_password',
            'confirm_password' => 'required|string|same:new_password',
        ], [
            'current_password.required' => 'Password saat ini harus diisi.',
            'current_password.string' => 'Password saat ini harus berupa teks.',
            'new_password.required' => 'Password baru harus diisi.',
            'new_password.string' => 'Password baru harus berupa teks.',
            'new_password.min' => 'Password baru minimal 6 karakter.',
            'new_password.different' => 'Password baru harus berbeda dengan password saat ini.',
            'confirm_password.required' => 'Konfirmasi password harus diisi.',
            'confirm_password.string' => 'Konfirmasi password harus berupa teks.',
            'confirm_password.same' => 'Konfirmasi password harus sama dengan password baru.',
        ]);

        // Custom validation: cek current password
        $validator->after(function ($validator) use ($request, $user) {
            if (!Hash::check($request->current_password, $user->password)) {
                $validator->errors()->add('current_password', 'Password saat ini tidak sesuai.');
            }
        });

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $user->password = Hash::make($request->new_password);
            $user->save();

            return response()->json([
                'success' => true,
                'message' => 'Password berhasil diubah.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengubah password: ' . $e->getMessage()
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

            if (!$adminUser->canAction('approved_user')) {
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
        try {
            // Validasi: posisi dan area wajib jika belum ada pada user
            $userForCheck = User::where('employee_id', $employee_id)->firstOrFail();
            $rules = [
                'position_id' => ['nullable', 'exists:positions,position_id'],
                'area_id' => ['nullable', 'exists:area,area_id'],
                'store_location_id' => ['nullable', 'exists:store_location,store_location_id']
            ];
            $validated = $request->validate($rules);
            $user = User::where('employee_id', $employee_id)->firstOrFail();
            $userApprover = $request->user();

            if (!$userApprover->canAction('approved_user')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki permission untuk approve user. Hanya IT Head Office dan Area Manager yang dapat approve user.'
                ], 403);
            }

            if ($request->has('store_location_id') && $request->store_location_id) {
                $storeLocation = StoreLocation::where('store_location_id', $request->store_location_id)->first();
                if ($request->area_id !== $storeLocation->area_id) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Area tidak sesuai dengan store location yang dipilih.'
                    ], 400);
                }
            }

            if ($user->approved_id != null) {
                return response()->json([
                    'success' => false,
                    'message' => 'User ini sudah memiliki approval sebelumnya.'
                ], 400);
            }

            $update = [
                'approved_id' => $userApprover->employee_id,
                'approved_at' => now(),
                'isActive' => true
            ];
            // Gunakan request jika dikirim, kalau tidak fall back ke nilai eksisting
            $update['position_id'] = $validated['position_id'] ?? $userForCheck->position_id;
            $update['area_id'] = $validated['area_id'] ?? $userForCheck->area_id;
            $update['store_location_id'] = array_key_exists('store_location_id', $validated)
                ? ($validated['store_location_id'] ?? null)
                : $userForCheck->store_location_id;

            $user->update($update);

            return response()->json([
                'success' => true,
                'message' => "User berhasil di-approve.",
                'data' => new UserResource($user)
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak valid: ' . implode(', ', $e->validator->errors()->all())
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat approve user: ' . $e->getMessage()
            ], 500);
        }
    }

    public function reactivate(Request $request, $employee_id)
    {
        try {
            $userApprover = $request->user();
            if (!$userApprover->canAction('approved_user')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki permission untuk reactivate user. Hanya IT Head Office dan Area Manager yang dapat reactivate user.'
                ], 403);
            }

            $user = User::where('employee_id', $employee_id)->firstOrFail();
            if ($user->isActive) {
                return response()->json([
                    'success' => false,
                    'message' => 'User ini sudah dalam status active.'
                ], 400);
            }

            $user->update([
                'isActive' => true
            ]);

            return response()->json([
                'success' => true,
                'message' => "User berhasil di-reactivate.",
                'data' => new UserResource($user)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat reactivate user: ' . $e->getMessage()
            ], 500);
        }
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
        try {
            $userApprover = $request->user();
            if (!$userApprover->canAction('deactivate_user')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki permission untuk deactivate user. Hanya IT Head Office dan Area Manager yang dapat deactivate user.'
                ], 403);
            }

            $user = User::findOrFail($employee_id);
            if (!$user->isActive) {
                return response()->json([
                    'success' => false,
                    'message' => 'User ini sudah dalam status inactive.'
                ], 400);
            }

            $user->update([
                'isActive' => false
            ]);

            return response()->json([
                'success' => true,
                'message' => "User berhasil di-deactivate.",
                'data' => new UserResource($user)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat deactivate user: ' . $e->getMessage()
            ], 500);
        }
    }

    public function userActivate(Request $request, $employee_id)
    {
        $userApprover = $request->user();

        if (!$userApprover->canAction('approved_user')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $user = User::findOrFail($employee_id);
        if ($user->approved_id != null && $user->isActive) {
            return response()->json([
                'success' => false,
                'message' => 'This user already Active.'
            ]);
        }

        $user->update([
            'approved_id' => $userApprover->employee_id,
            'approved_at' => now(),
            'isActive' => true
        ]);

        return response()->json([
            'message' => 'You Activate this user.',
            'data' => new UserResource($user)
        ]);
    }
}
