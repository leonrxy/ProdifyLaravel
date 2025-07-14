<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\SendEmailVerification;
use App\Models\Role;
use Illuminate\Http\Request;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Hash;

class ApiAuthController extends Controller
{
    use ApiResponse;
    /**
     * Handle user login and return API token.
     */
    public function login(Request $request)
    {
        // Validasi input
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string'
        ]);

        // Cari user berdasarkan email
        $user = User::where('email', $credentials['email'])->first();

        // Verifikasi user dan password
        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Email atau password salah.'
            ], 401);
        }

        // Buat token baru
        $token = $user->createToken('api-token')->plainTextToken;

        // Return token dan data user
        return $this->successResponse([
            'access_token' => $token,
            'token_type' => 'Bearer',
        ], 'Login successful');
    }

    /**
     * Logout and revoke token.
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return $this->successResponse([], 'Logout successful');
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:users',
            'password' => 'required|string|min:6',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => bcrypt($request->password),
            'role_id' => Role::where('name', 'user')->first()->id,
        ]);

        SendEmailVerification::dispatch($user)->onQueue('emails');

        $token = $user->createToken('API Token')->plainTextToken;

        return response()->json([
            'message' => 'Silakan cek email untuk verifikasi.',
            'token' => $token,
        ]);
    }

    public function sendVerificationEmail(Request $request)
    {
        if (!$request->user()->hasVerifiedEmail()) {
            SendEmailVerification::dispatch($request->user())->onQueue('emails');
            return $this->successResponse([], 'Email verification sent.');
        }

        return $this->errorResponse('Email already verified.', 400);
    }
}
