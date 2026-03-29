<?php

namespace App\Services;

use App\Exceptions\SocialAuthException;
use App\Exceptions\SocialEmailMissingException;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class SocialAuthService
{
    /**
     * @return array<string, mixed>
     */
    public function authenticate(string $provider, string $accessToken): array
    {
        try {
            $socialUser = Socialite::driver($provider)
                ->stateless()
                ->userFromToken($accessToken);
        } catch (Throwable $e) {
            Log::channel('auth')->warning('Social auth failure', [
                'provider' => $provider,
                'error' => $e->getMessage(),
                'previous' => $e->getPrevious()?->getMessage(),
                'class' => get_class($e),
                'ip' => request()->ip(),
            ]);

            throw new SocialAuthException($provider);
        }

        if (! $socialUser->getEmail()) {
            throw new SocialEmailMissingException($provider);
        }

        $user = User::where('email', $socialUser->getEmail())->first();

        if ($user) {
            $user->update([
                'provider' => $provider,
                'provider_id' => $socialUser->getId(),
                'avatar' => $socialUser->getAvatar(),
            ]);

            Log::channel('auth')->info('Social account linked', [
                'user_id' => $user->id,
                'provider' => $provider,
                'ip' => request()->ip(),
            ]);
        } else {
            $name = $socialUser->getName() ?: str($socialUser->getEmail())->before('@')->toString();

            $user = User::create([
                'name' => $name,
                'email' => $socialUser->getEmail(),
                'provider' => $provider,
                'provider_id' => $socialUser->getId(),
                'avatar' => $socialUser->getAvatar(),
                'email_verified_at' => now(),
            ]);

            Log::channel('auth')->info('User registered via social', [
                'user_id' => $user->id,
                'provider' => $provider,
                'ip' => request()->ip(),
            ]);
        }

        $token = Auth::login($user);

        Log::channel('auth')->info('User logged in', [
            'user_id' => $user->id,
            'provider' => $provider,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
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
