<?php

use App\Events\MessagesRead;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;
use Laravel\Sanctum\Sanctum;

function directChat(User $a, User $b): Conversation
{
    $conversation = Conversation::factory()->direct()->create(['created_by' => $a->id]);
    $conversation->participants()->attach([$a->id, $b->id]);

    return $conversation;
}

it('marks incoming messages as delivered and broadcasts once', function () {
    Broadcast::fake();

    $sender = User::factory()->create();
    $me = User::factory()->create();
    $conversation = directChat($sender, $me);

    Message::factory()->count(3)->create([
        'conversation_id' => $conversation->id,
        'user_id' => $sender->id,
    ]);

    Sanctum::actingAs($me);

    $this->postJson('/api/conversations/'.$conversation->id.'/receipts/delivered')
        ->assertOk()
        ->assertJsonPath('delivered', 3);

    expect(\App\Models\MessageReceipt::where('user_id', $me->id)->whereNotNull('delivered_at')->count())
        ->toBe(3);

    Broadcast::assertSent(\App\Events\MessageDelivered::class);
});

it('is idempotent: delivering twice changes nothing', function () {
    $sender = User::factory()->create();
    $me = User::factory()->create();
    $conversation = directChat($sender, $me);

    Message::factory()->count(2)->create([
        'conversation_id' => $conversation->id,
        'user_id' => $sender->id,
    ]);

    Sanctum::actingAs($me);

    $this->postJson('/api/conversations/'.$conversation->id.'/receipts/delivered')->assertJsonPath('delivered', 2);
    $this->postJson('/api/conversations/'.$conversation->id.'/receipts/delivered')->assertJsonPath('delivered', 0);
});

it('marks messages as read and fills delivered too', function () {
    Broadcast::fake();

    $sender = User::factory()->create();
    $me = User::factory()->create();
    $conversation = directChat($sender, $me);

    Message::factory()->count(2)->create([
        'conversation_id' => $conversation->id,
        'user_id' => $sender->id,
    ]);

    Sanctum::actingAs($me);

    $this->postJson('/api/conversations/'.$conversation->id.'/receipts/read')
        ->assertJsonPath('read', 2);

    expect(\App\Models\MessageReceipt::where('user_id', $me->id)->whereNotNull('read_at')->count())->toBe(2);
    expect(\App\Models\MessageReceipt::where('user_id', $me->id)->whereNotNull('delivered_at')->count())->toBe(2);

    Broadcast::assertSent(MessagesRead::class);
});

it('never marks my own messages with my receipt', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();
    $conversation = directChat($me, $other);

    Message::factory()->count(2)->create([
        'conversation_id' => $conversation->id,
        'user_id' => $me->id,
    ]);

    Sanctum::actingAs($me);

    $this->postJson('/api/conversations/'.$conversation->id.'/receipts/read')->assertJsonPath('read', 0);
});

it('forbids receipts from non-participants', function () {
    $stranger = User::factory()->create();
    $conversation = directChat(User::factory()->create(), User::factory()->create());

    Sanctum::actingAs($stranger);

    $this->postJson('/api/conversations/'.$conversation->id.'/receipts/read')->assertForbidden();
});
