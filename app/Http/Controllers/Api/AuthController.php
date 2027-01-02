<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Http\Requests\LoginRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function register(RegisterRequest $request)
    {
        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'password' => $validated['password'],
        ]);

        $user->refresh();
        
        $token = $user->createToken('booky-mobile')->plainTextToken;

        return response()->json([
            'message' => __('Account created successfully.'),
            'user' => $user,
            'token' => $token,
        ], 201);
    }



    public function login(LoginRequest $request)
    {
        $validated = $request->validated();

        $user = User::where('phone', $validated['phone'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => __('Invalid phone number or password.'),
            ], 401);
        }

        $token = $user->createToken('booky-mobile')->plainTextToken;

        return response()->json([
            'message' => __('Login successful.'),
            'user' => $user,
            'token' => $token,
        ]);
    }


    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => __('Logout successful.'),
        ]);
    }

}
