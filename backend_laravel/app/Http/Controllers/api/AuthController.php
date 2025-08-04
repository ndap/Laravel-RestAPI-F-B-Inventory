<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function register(RegisterUserRequest $request)
    {
        $data = $request->validated();
        $data['password'] = Hash::make($data['password']);
        $data['isActive'] = false;
        $user = User::create($data);


        return response()->json(new UserResource($user));
    }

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
                'message' => 'Login gagal. Data tidak cocok.'
            ], 401);
        }

        // if ($user->isActive == false) {
        //     return response()->json([
        //         'message' => 'Maaf, akun anda belum memiliki approval, tolong hubungi IT Head Office.'
        //     ], 403);
        // }

        // Generate token (Laravel Sanctum)
        $tokenName = $remember ? 'auth_token_remember' : 'auth_token';
        $token = $user->createToken($tokenName)->plainTextToken;

        return response()->json([
            'user' => new UserResource($user),
            'token' => $token,
            'remember' => $remember
        ]);
    }
}
