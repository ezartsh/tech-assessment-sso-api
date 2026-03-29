<?php

use App\Models\User;
use Tymon\JWTAuth\Facades\JWTAuth;

describe('POST /api/v1/auth/token/refresh/', function () {
    it('refreshes a valid token and returns new JWT', function () {
        $user = User::factory()->create();
        $token = JWTAuth::fromUser($user);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/auth/token/refresh/');

        $response->assertSuccessful()
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'data' => [
                    'token' => ['access_token', 'token_type', 'expires_in'],
                ],
            ]);
    });

    it('returns 401 when no token provided', function () {
        $response = $this->postJson('/api/v1/auth/token/refresh/');

        $response->assertUnauthorized();
    });
});
