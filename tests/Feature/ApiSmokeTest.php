<?php

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

// Part 15: end-to-end smoke over the main happy path — register/login,
// create conversation, send, read history, receipts, search.
it('walks the main chat flow end to end', function () {
    Queue::fake();

    $this->postJson('/api/auth/register', [
        'name' => 'Smoke One',
        'email' => 'smoke1@kallimna.test',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertCreated();

    $b = User::factory()->create();
    $a = User::where('email', 'smoke1@kallimna.test')->firstOrFail();

    $token = $a->createToken('smoke')->plainTextToken;

    $conversation = $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/conversations', ['type' => 'direct', 'user_id' => $b->id])
        ->assertCreated();

    $id = $conversation->json('id');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/conversations/'.$id.'/messages', [
            'body' => 'smoke test hello',
            'client_message_id' => 'smoke-1',
        ])->assertCreated();

    $history = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/conversations/'.$id.'/messages')
        ->assertOk();

    expect(collect($history->json('data'))->pluck('body'))->toContain('smoke test hello');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/conversations/'.$id.'/search?q=smoke')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/conversations/'.$id.'/receipts/read', [])
        ->assertOk();
});
