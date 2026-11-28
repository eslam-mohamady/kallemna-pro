<?php

use App\Models\Conversation;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

// Client events (whispers) travel browser -> Reverb -> browsers without
// touching Laravel, so a feature test cannot observe them directly.
// What we CAN test is the only server-side gate: channel authorization.

it('allows members to subscribe to the channel that carries typing whispers', function () {
    $me = User::factory()->create();
    $conversation = Conversation::factory()->direct()->create(['created_by' => $me->id]);
    $conversation->participants()->attach([$me->id]);

    Sanctum::actingAs($me);

    $this->postJson('/broadcasting/auth', [
        'socket_id' => '111.222',
        'channel_name' => 'private-conversations.'.$conversation->id,
    ])->assertOk();
});

it('blocks non-members from the typing channel', function () {
    $stranger = User::factory()->create();
    $conversation = Conversation::factory()->direct()->create(['created_by' => User::factory()]);

    Sanctum::actingAs($stranger);

    $this->postJson('/broadcasting/auth', [
        'socket_id' => '111.222',
        'channel_name' => 'private-conversations.'.$conversation->id,
    ])->assertForbidden();
});
