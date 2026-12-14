<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(private UserRepositoryInterface $users) {}

    public function register(array $data): array
    {
        return $this->issueToken($this->users->create($data));
    }

    public function login(string $email, string $password): array
    {
        $user = $this->users->findByEmail($email);

        if (! $user || ! $user->password || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages(['email' => 'Email atau password salah.']);
        }

        return $this->issueToken($user);
    }

    public function issueToken(User $user): array
    {
        return ['user' => $user, 'token' => $user->createToken('api')->plainTextToken];
    }

    public function loginWithGoogle(string $googleId, string $email, string $name): array
    {
        $user = $this->users->findByGoogleId($googleId)
            ?? $this->users->findByEmail($email)
            ?? $this->users->create(['name' => $name, 'email' => $email]);

        if (! $user->google_id) {
            // Email belum terverifikasi: reset password & token lama
            // biar akun yang didaftarin orang lain nggak bisa dibajak
            if (! $user->email_verified_at) {
                $user->password = null;
                $user->tokens()->delete();
            }
            $user->forceFill(['google_id' => $googleId, 'email_verified_at' => now()])->save();
        }

        return $this->issueToken($user);
    }
}
