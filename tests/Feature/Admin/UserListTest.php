<?php

use App\Models\User;
use Tymon\JWTAuth\Facades\JWTAuth;

describe('GET /api/v1/admin/users/', function () {
    it('returns paginated user list for admin', function () {
        $admin = User::factory()->admin()->create();
        User::factory()->count(5)->create();
        $token = JWTAuth::fromUser($admin);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/admin/users/');

        $response->assertSuccessful()
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'data' => [
                    'users',
                    'pagination' => ['current_page', 'last_page', 'per_page', 'total'],
                ],
            ]);
    });

    it('returns 403 when non-admin user tries to access', function () {
        $user = User::factory()->create();
        $token = JWTAuth::fromUser($user);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/admin/users/');

        $response->assertForbidden()
            ->assertJson([
                'success' => false,
                'error' => ['code' => 'UNAUTHORIZED'],
            ]);
    });

    it('returns 401 when unauthenticated', function () {
        $response = $this->getJson('/api/v1/admin/users/');

        $response->assertUnauthorized();
    });
});
