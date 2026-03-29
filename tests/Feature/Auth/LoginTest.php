<?php

use App\Models\User;

describe('POST /api/v1/auth/login/', function () {
    it('logs in with valid credentials and returns JWT', function () {
        $user = User::factory()->create([
            'email' => 'user@example.com',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->postJson('/api/v1/auth/login/', [
            'email' => 'user@example.com',
            'password' => 'password123',
        ]);

        $response->assertSuccessful()
            ->assertJsonStructure([
                'success',
                'data' => [
                    'user' => ['id', 'name', 'email'],
                    'token' => ['access_token', 'token_type', 'expires_in'],
                ],
            ])
            ->assertJson(['success' => true]);
    });

    it('returns 401 for invalid credentials', function () {
        User::factory()->create(['email' => 'user@example.com', 'password' => bcrypt('correct')]);

        $response = $this->postJson('/api/v1/auth/login/', [
            'email' => 'user@example.com',
            'password' => 'wrong',
        ]);

        $response->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'error' => ['code' => 'INVALID_CREDENTIALS'],
            ]);
    });

    it('returns 422 on validation failure', function () {
        $response = $this->postJson('/api/v1/auth/login/', [
            'email' => 'not-an-email',
        ]);

        $response->assertUnprocessable()
            ->assertJson(['success' => false]);
    });
});
