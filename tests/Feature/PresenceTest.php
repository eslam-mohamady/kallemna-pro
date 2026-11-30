<?php

use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('authorizes the presence channel and shares user data', function () {
    $me = User::factory()->create();

    Sanctum::actingAs($me);

    $response = $this->postJson('/broadcasting/auth', [
        'socket_id' => '123.456',
        'channel_name' => 'presence-presence-online',
    ])->assertOk();

    $decoded = json_decode($response->json('channel_data'), true);

    expect((int) $decoded['user_id'])->toBe($me->id);
    expect($decoded['user_info'])->toMatchArray(['id' => $me->id, 'name' => $me->name]);
});

it('rejects guests from the presence channel', function () {
    $this->postJson('/broadcasting/auth', [
        'socket_id' => '123.456',
        'channel_name' => 'presence-presence-online',
    ])->assertUnauthorized();
});

it('stamps last_seen_at on api activity', function () {
    $me = User::factory()->create(['last_seen_at' => null]);

    Sanctum::actingAs($me);

    $this->getJson('/api/me')->assertOk();

    expect($me->fresh()->last_seen_at)->not->toBeNull();
});

it('does not restamp last_seen_at more than once per minute', function () {
    $me = User::factory()->create(['last_seen_at' => now()->subSeconds(30)]);

    Sanctum::actingAs($me);

    $this->getJson('/api/me')->assertOk();

    expect($me->fresh()->last_seen_at->diffInSeconds(now()))->toBeGreaterThan(25);
});

it('authorizes a private conversation channel with a real bearer token (what the browser sends)', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();
    $conversation = \App\Models\Conversation::create(['type' => 'direct', 'created_by' => $me->id]);
    $conversation->participants()->attach([$me->id, $other->id]);
    $token = $me->createToken('browser')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/broadcasting/auth', [
            'socket_id' => '123.456',
            'channel_name' => 'private-conversations.'.$conversation->id,
        ])->assertOk();
});
