<?php

use App\Jobs\SendChatNotification;
use App\Models\Conversation;
use App\Models\User;
use App\Notifications\NewChatMessage;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

it('queues a notification job when a message is sent', function () {
    Queue::fake();

    [$a, $b] = User::factory()->count(2)->create();
    $conversation = Conversation::factory()->direct()->create(['created_by' => $a->id]);
    $conversation->participants()->attach([$a->id, $b->id]);

    Sanctum::actingAs($a);

    $this->postJson('/api/conversations/'.$conversation->id.'/messages', [
        'body' => 'hello',
    ])->assertCreated();

    Queue::assertPushed(SendChatNotification::class);
});

it('notifies other participants but not the sender', function () {
    Notification::fake();

    [$a, $b] = User::factory()->count(2)->create();
    $conversation = Conversation::factory()->direct()->create(['created_by' => $a->id]);
    $conversation->participants()->attach([$a->id, $b->id]);

    $message = $conversation->messages()->create([
        'user_id' => $a->id,
        'body' => 'hello',
    ]);

    (new SendChatNotification($message))->handle();

    Notification::assertSentTo($b, NewChatMessage::class);
    Notification::assertNotSentTo($a, NewChatMessage::class);
});

it('skips participants who muted the conversation', function () {
    Notification::fake();

    [$a, $b] = User::factory()->count(2)->create();
    $conversation = Conversation::factory()->direct()->create(['created_by' => $a->id]);
    $conversation->participants()->attach([$a->id, $b->id]);
    $conversation->participants()->updateExistingPivot($b->id, ['muted_at' => now()]);

    $message = $conversation->messages()->create([
        'user_id' => $a->id,
        'body' => 'hello',
    ]);

    (new SendChatNotification($message))->handle();

    Notification::assertNotSentTo($b, NewChatMessage::class);
});

it('stores and removes a push subscription', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/push/subscribe', [
        'endpoint' => 'https://push.example.com/abc123',
        'keys' => ['p256dh' => 'key', 'auth' => 'token'],
    ])->assertCreated();

    $this->assertDatabaseHas('push_subscriptions', [
        'user_id' => $user->id,
        'endpoint' => 'https://push.example.com/abc123',
    ]);

    $this->postJson('/api/push/unsubscribe', [
        'endpoint' => 'https://push.example.com/abc123',
    ])->assertOk();

    $this->assertDatabaseMissing('push_subscriptions', [
        'endpoint' => 'https://push.example.com/abc123',
    ]);
});

it('toggles mute for the current user only', function () {
    [$a, $b] = User::factory()->count(2)->create();
    $conversation = Conversation::factory()->direct()->create(['created_by' => $a->id]);
    $conversation->participants()->attach([$a->id, $b->id]);

    Sanctum::actingAs($a);

    $this->postJson('/api/conversations/'.$conversation->id.'/mute', ['muted' => true])
        ->assertOk();

    $this->assertDatabaseHas('conversation_participants', [
        'conversation_id' => $conversation->id,
        'user_id' => $a->id,
    ]);

    expect($conversation->participants()->where('users.id', $a->id)->first()->pivot->muted_at)
        ->not->toBeNull()
        ->and($conversation->participants()->where('users.id', $b->id)->first()->pivot->muted_at)
        ->toBeNull();
});
