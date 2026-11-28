<?php

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

function chatWith(User $user): Conversation
{
    $conversation = Conversation::factory()->direct()->create(['created_by' => $user->id]);
    $conversation->participants()->attach([$user->id]);

    return $conversation;
}

it('stores a message and returns it', function () {
    $me = User::factory()->create();
    $conversation = chatWith($me);

    Sanctum::actingAs($me);

    $this->postJson('/api/conversations/'.$conversation->id.'/messages', [
        'body' => 'hello world',
    ])->assertCreated()->assertJsonPath('body', 'hello world');

    $this->assertDatabaseHas('messages', [
        'conversation_id' => $conversation->id,
        'body' => 'hello world',
    ]);
});

it('rejects messages from non-participants', function () {
    $me = User::factory()->create();
    $stranger = User::factory()->create();
    $conversation = chatWith($me);

    Sanctum::actingAs($stranger);

    $this->postJson('/api/conversations/'.$conversation->id.'/messages', [
        'body' => 'intruder',
    ])->assertForbidden();
});

it('paginates messages with a cursor', function () {
    $me = User::factory()->create();
    $conversation = chatWith($me);

    Message::factory()->count(45)->create([
        'conversation_id' => $conversation->id,
        'user_id' => $me->id,
    ]);

    Sanctum::actingAs($me);

    $firstPage = $this->getJson('/api/conversations/'.$conversation->id.'/messages');

    $firstPage->assertOk();
    expect($firstPage->json('data'))->toHaveCount(20);
    expect($firstPage->json('meta.next_cursor'))->not->toBeNull();

    $secondPage = $this->getJson('/api/conversations/'.$conversation->id.'/messages?cursor='.$firstPage->json('meta.next_cursor'));

    expect($secondPage->json('data'))->toHaveCount(20);

    $firstIds = collect($firstPage->json('data'))->pluck('id');
    $secondIds = collect($secondPage->json('data'))->pluck('id');
    expect($firstIds->intersect($secondIds))->toBeEmpty();
});

it('lets the sender edit a text message', function () {
    $me = User::factory()->create();
    $conversation = chatWith($me);
    $message = Message::factory()->create([
        'conversation_id' => $conversation->id,
        'user_id' => $me->id,
    ]);

    Sanctum::actingAs($me);

    $this->putJson('/api/messages/'.$message->id, ['body' => 'edited'])
        ->assertOk()
        ->assertJsonPath('body', 'edited');

    expect($message->fresh()->edited_at)->not->toBeNull();
});

it('forbids editing someone elses message', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();
    $conversation = chatWith($me);
    $conversation->participants()->attach([$other->id]);
    $message = Message::factory()->create([
        'conversation_id' => $conversation->id,
        'user_id' => $me->id,
    ]);

    Sanctum::actingAs($other);

    $this->putJson('/api/messages/'.$message->id, ['body' => 'hack'])->assertForbidden();
});

it('soft deletes a message and hides it from the list', function () {
    $me = User::factory()->create();
    $conversation = chatWith($me);
    $message = Message::factory()->create([
        'conversation_id' => $conversation->id,
        'user_id' => $me->id,
    ]);

    Sanctum::actingAs($me);

    $this->deleteJson('/api/messages/'.$message->id)->assertOk();

    $ids = collect($this->getJson('/api/conversations/'.$conversation->id.'/messages')->json('data'))->pluck('id');

    expect($ids)->not->toContain($message->id);
    expect(Message::withTrashed()->find($message->id))->not->toBeNull();
});
