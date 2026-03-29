<?php

use App\Models\User;
use Tymon\JWTAuth\Facades\JWTAuth;

describe('GET /api/v1/users/profile/', function () {
    it('returns the authenticated user profile', function () {
        $user = User::factory()->create();
        $token = JWTAuth::fromUser($user);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/users/profile/');

        $response->assertSuccessful()
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'email' => $user->email,
                    ],
                ],
            ]);
    });

    it('returns 401 when unauthenticated', function () {
        $response = $this->getJson('/api/v1/users/profile/');

        $response->assertUnauthorized();
    });
});

describe('PUT /api/v1/users/profile/', function () {
    it('updates the user profile', function () {
        $user = User::factory()->create(['name' => 'Old Name']);
        $token = JWTAuth::fromUser($user);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson('/api/v1/users/profile/', [
                'name' => 'New Name',
            ]);

        $response->assertSuccessful()
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => ['name' => 'New Name'],
                ],
            ]);

        expect($user->fresh()->name)->toBe('New Name');
    });

    it('ignores unknown fields like email', function () {
        $user = User::factory()->create();
        $token = JWTAuth::fromUser($user);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson('/api/v1/users/profile/', [
                'email' => 'new@example.com',
            ]);

        $response->assertSuccessful();
        expect($user->fresh()->email)->toBe($user->email);
    });

    it('returns 401 when unauthenticated', function () {
        $response = $this->putJson('/api/v1/users/profile/', ['name' => 'test']);

        $response->assertUnauthorized();
    });
});
