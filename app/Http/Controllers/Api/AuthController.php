<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function __construct(private AuthService $auth) {}

    public function register(RegisterRequest $request)
    {
        return $this->tokenResponse($this->auth->register($request->validated()), 201);
    }

    public function login(LoginRequest $request)
    {
        return $this->tokenResponse($this->auth->login(...$request->validated()));
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logout berhasil.']);
    }

    public function me(Request $request)
    {
        return new UserResource($request->user());
    }

    private function tokenResponse(array $result, int $status = 200)
    {
        return response()->json([
            'user' => new UserResource($result['user']),
            'token' => $result['token'],
        ], $status);
    }

    public function googleRedirect()
    {
        return Socialite::driver('google')->stateless()->redirect();
    }

    public function googleCallback(Request $request)
    {
        abort_unless($request->has('code'), 422, 'Login Google dibatalkan.');

        $google = Socialite::driver('google')->stateless()->user();
        abort_unless($google->user['email_verified'] ?? false, 403, 'Email Google belum terverifikasi.');

        return $this->tokenResponse($this->auth->loginWithGoogle(
            $google->getId(),
            $google->getEmail(),
            $google->getName() ?? $google->getEmail(),
        ));
    }
}
