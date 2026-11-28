<?php

use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('registers a new user and returns a token', function () {
    $response = $this->postJson('/api/auth/register', [
        'name' => 'Islam',
        'email' => 'islam@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertCreated()
        ->assertJsonStructure(['user' => ['id', 'name', 'email'], 'token']);

    $this->assertDatabaseHas('users', ['email' => 'islam@example.com']);
});

it('rejects registration with an existing email', function () {
    User::factory()->create(['email' => 'islam@example.com']);

    $this->postJson('/api/auth/register', [
        'name' => 'Islam',
        'email' => 'islam@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertUnprocessable()->assertJsonValidationErrors('email');
});

it('logs in with correct credentials', function () {
    User::factory()->create([
        'email' => 'islam@example.com',
        'password' => 'password123',
    ]);

    $this->postJson('/api/auth/login', [
        'email' => 'islam@example.com',
        'password' => 'password123',
    ])->assertOk()->assertJsonStructure(['token']);
});

it('rejects login with a wrong password', function () {
    User::factory()->create([
        'email' => 'islam@example.com',
        'password' => 'password123',
    ]);

    $this->postJson('/api/auth/login', [
        'email' => 'islam@example.com',
        'password' => 'wrong-password',
    ])->assertUnprocessable();
});

it('returns the authenticated user on /me', function () {
    $user = User::factory()->create();

    Sanctum::actingAs($user);

    $this->getJson('/api/me')
        ->assertOk()
        ->assertJsonPath('id', $user->id);
});

it('blocks /me without a token', function () {
    $this->getJson('/api/me')->assertUnauthorized();
});

it('revokes the token on logout', function () {
    $user = User::factory()->create();
    $token = $user->createToken('api')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/auth/logout')
        ->assertOk();

    expect($user->tokens()->count())->toBe(0);
});
