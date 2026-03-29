<?php

namespace App\Services;

use App\Exceptions\InvalidCredentialsException;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AuthService
{
    /**
     * @return array<string, mixed>
     */
    public function login(string $email, string $password): array
    {
        $token = Auth::attempt(['email' => $email, 'password' => $password]);

        if (! $token) {
            Log::channel('auth')->warning('Failed login attempt', [
                'email' => $email,
                'ip' => request()->ip(),
                'reason' => 'invalid_credentials',
            ]);

            throw new InvalidCredentialsException;
        }

        $user = Auth::user();

        Log::channel('auth')->info('User logged in', [
            'user_id' => $user->id,
            'provider' => 'credentials',
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return $this->formatTokenResponse($user, $token);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function register(array $data): array
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $token = Auth::login($user);

        Log::channel('auth')->info('User registered', [
            'user_id' => $user->id,
            'ip' => request()->ip(),
        ]);

        return $this->formatTokenResponse($user, $token);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatTokenResponse(User $user, string $token): array
    {
        return [
            'user' => new UserResource($user),
            'token' => [
                'access_token' => $token,
                'token_type' => 'bearer',
                'expires_in' => config('jwt.ttl') * 60,
            ],
        ];
    }
}
