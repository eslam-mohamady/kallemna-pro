<?php

use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;
use Laravel\Sanctum\Sanctum;

it('broadcasts MessageSent when a message is stored', function () {
    Broadcast::fake();

    $me = User::factory()->create();
    $conversation = Conversation::factory()->direct()->create(['created_by' => $me->id]);
    $conversation->participants()->attach([$me->id]);

    Sanctum::actingAs($me);

    $this->postJson('/api/conversations/'.$conversation->id.'/messages', [
        'body' => 'live message',
    ])->assertCreated();

    Broadcast::assertSent(MessageSent::class, function (MessageSent $event) use ($conversation) {
        return $event->message->conversation_id === $conversation->id
            && $event->broadcastWith()['body'] === 'live message';
    });
});

it('authorizes only participants on the conversation channel', function () {
    $me = User::factory()->create();
    $stranger = User::factory()->create();
    $conversation = Conversation::factory()->direct()->create(['created_by' => $me->id]);
    $conversation->participants()->attach([$me->id]);

    Sanctum::actingAs($me);

    $this->postJson('/broadcasting/auth', [
        'socket_id' => '123.456',
        'channel_name' => 'private-conversations.'.$conversation->id,
    ])->assertOk();

    Sanctum::actingAs($stranger);

    $this->postJson('/broadcasting/auth', [
        'socket_id' => '123.456',
        'channel_name' => 'private-conversations.'.$conversation->id,
    ])->assertForbidden();
});

it('broadcastWith hides internal fields and exposes the needed ones', function () {
    $me = User::factory()->create();
    $conversation = Conversation::factory()->direct()->create(['created_by' => $me->id]);
    $conversation->participants()->attach([$me->id]);

    $message = $conversation->messages()->create([
        'user_id' => $me->id,
        'body' => 'secret body',
    ]);
    $message->load('sender');

    $payload = (new MessageSent($message))->broadcastWith();

    expect($payload)->toHaveKeys(['id', 'conversation_id', 'type', 'body', 'sender', 'created_at'])
        ->and($payload['sender'])->not->toHaveKey('email');
});
