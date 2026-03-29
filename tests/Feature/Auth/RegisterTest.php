<?php

use App\Models\User;

describe('POST /api/v1/auth/register/', function () {
    it('registers a new user and returns JWT', function () {
        $response = $this->postJson('/api/v1/auth/register/', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user' => ['id', 'name', 'email', 'is_admin'],
                    'token' => ['access_token', 'token_type', 'expires_in'],
                ],
            ])
            ->assertJson(['success' => true]);

        expect(User::where('email', 'test@example.com')->exists())->toBeTrue();
    });

    it('returns 422 when validation fails', function () {
        $response = $this->postJson('/api/v1/auth/register/', [
            'email' => 'not-an-email',
            'password' => 'short',
        ]);

        $response->assertUnprocessable()
            ->assertJson([
                'success' => false,
                'error' => ['code' => 'VALIDATION_ERROR'],
            ]);
    });

    it('returns 422 when passwords do not match', function () {
        $response = $this->postJson('/api/v1/auth/register/', [
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'different',
        ]);

        $response->assertUnprocessable();
    });

    it('returns 422 when email is already taken at the validation layer', function () {
        User::factory()->create(['email' => 'taken@example.com']);

        $response = $this->postJson('/api/v1/auth/register/', [
            'name' => 'Test',
            'email' => 'taken@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertUnprocessable();
    });
});
