<?php

use App\Models\User;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

describe('POST /api/v1/auth/google/', function () {
    it('creates a new user and returns JWT when token is valid', function () {
        $socialUser = new SocialiteUser;
        $socialUser->id = '123456';
        $socialUser->name = 'John Doe';
        $socialUser->email = 'john@example.com';
        $socialUser->avatar = 'https://example.com/avatar.jpg';
        $socialUser->token = 'fake-access-token';

        Socialite::shouldReceive('driver->stateless->userFromToken')
            ->once()
            ->andReturn($socialUser);

        $response = $this->postJson('/api/v1/auth/google/', [
            'access_token' => 'fake-access-token',
        ]);

        $response->assertSuccessful()
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'data' => [
                    'user' => ['id', 'name', 'email', 'provider'],
                    'token' => ['access_token'],
                ],
            ]);

        expect(User::where('email', 'john@example.com')->where('provider', 'google')->exists())->toBeTrue();
    });

    it('links existing user when email already exists', function () {
        $existingUser = User::factory()->create(['email' => 'john@example.com']);

        $socialUser = new SocialiteUser;
        $socialUser->id = '123456';
        $socialUser->name = 'John Doe';
        $socialUser->email = 'john@example.com';
        $socialUser->avatar = null;
        $socialUser->token = 'fake-access-token';

        Socialite::shouldReceive('driver->stateless->userFromToken')
            ->once()
            ->andReturn($socialUser);

        $response = $this->postJson('/api/v1/auth/google/', [
            'access_token' => 'fake-access-token',
        ]);

        $response->assertSuccessful();

        expect(User::count())->toBe(1);
        expect($existingUser->fresh()->provider)->toBe('google');
    });

    it('returns 401 when access token is invalid', function () {
        Socialite::shouldReceive('driver->stateless->userFromToken')
            ->once()
            ->andThrow(new Exception('Invalid token'));

        $response = $this->postJson('/api/v1/auth/google/', [
            'access_token' => 'invalid-token',
        ]);

        $response->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'error' => ['code' => 'SOCIAL_AUTH_FAILED'],
            ]);
    });

    it('returns 422 when provider does not return email', function () {
        $socialUser = new SocialiteUser;
        $socialUser->id = '123456';
        $socialUser->name = 'John Doe';
        $socialUser->email = null;
        $socialUser->token = 'fake-access-token';

        Socialite::shouldReceive('driver->stateless->userFromToken')
            ->once()
            ->andReturn($socialUser);

        $response = $this->postJson('/api/v1/auth/google/', [
            'access_token' => 'fake-access-token',
        ]);

        $response->assertUnprocessable()
            ->assertJson([
                'success' => false,
                'error' => ['code' => 'SOCIAL_EMAIL_MISSING'],
            ]);
    });

    it('returns 422 when access_token is missing', function () {
        $response = $this->postJson('/api/v1/auth/google/', []);

        $response->assertUnprocessable();
    });
});
