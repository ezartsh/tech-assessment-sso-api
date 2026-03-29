<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\SocialLoginRequest;
use App\Http\Traits\ApiResponse;
use App\Services\AuthService;
use App\Services\SocialAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenBlacklistedException;

class AuthController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AuthService $authService,
        private readonly SocialAuthService $socialAuthService,
    ) {}

    /**
     * @unauthenticated
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login(
            $request->validated('email'),
            $request->validated('password'),
        );

        return $this->successResponse('Login successful', $result);
    }

    /**
     * @unauthenticated
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authService->register($request->validated());

        return $this->successResponse('Registration successful', $result, 201);
    }

    /**
     * @unauthenticated
     */
    public function google(SocialLoginRequest $request): JsonResponse
    {
        $result = $this->socialAuthService->authenticate('google', $request->validated('access_token'));

        return $this->successResponse('Login successful', $result);
    }

    /**
     * @unauthenticated
     */
    public function facebook(SocialLoginRequest $request): JsonResponse
    {
        $result = $this->socialAuthService->authenticate('facebook', $request->validated('access_token'));

        return $this->successResponse('Login successful', $result);
    }

    public function refresh(): JsonResponse
    {
        try {
            $newToken = Auth::refresh();

            Log::channel('auth')->info('Token refreshed', [
                'user_id' => Auth::id(),
                'ip' => request()->ip(),
            ]);

            return $this->successResponse('Token refreshed', [
                'token' => [
                    'access_token' => $newToken,
                    'token_type' => 'bearer',
                    'expires_in' => config('jwt.ttl') * 60,
                ],
            ]);
        } catch (TokenBlacklistedException $e) {
            return $this->errorResponse('Token has been blacklisted.', 'TOKEN_BLACKLISTED', 401);
        } catch (JWTException $e) {
            return $this->errorResponse('Could not refresh token.', 'TOKEN_INVALID', 401);
        }
    }
}
