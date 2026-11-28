<?php

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('lists only conversations the user participates in', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();

    $mine = Conversation::factory()->direct()->create(['created_by' => $me->id]);
    $mine->participants()->attach([$me->id, $other->id]);

    $notMine = Conversation::factory()->create(['created_by' => $other->id]);
    $notMine->participants()->attach([$other->id]);

    Sanctum::actingAs($me);

    $response = $this->getJson('/api/conversations');

    $response->assertOk();
    expect(collect($response->json('data'))->pluck('id'))
        ->toContain($mine->id)
        ->not->toContain($notMine->id);
});

it('returns the same direct conversation instead of duplicating it', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();

    Sanctum::actingAs($me);

    $first = $this->postJson('/api/conversations', [
        'type' => 'direct',
        'user_id' => $other->id,
    ])->assertCreated();

    $second = $this->postJson('/api/conversations', [
        'type' => 'direct',
        'user_id' => $other->id,
    ])->assertOk();

    expect($second->json('id'))->toBe($first->json('id'));
    expect(Conversation::where('type', 'direct')->count())->toBe(1);
});

it('creates a group with the creator as admin', function () {
    $me = User::factory()->create();
    $members = User::factory()->count(2)->create();

    Sanctum::actingAs($me);

    $response = $this->postJson('/api/conversations', [
        'type' => 'group',
        'name' => 'Test Group',
        'user_ids' => $members->pluck('id')->all(),
    ])->assertCreated();

    $conversation = Conversation::find($response->json('id'));

    expect($conversation->participants)->toHaveCount(3);
    expect($conversation->membership()->where('user_id', $me->id)->first()->role)->toBe('admin');
});

it('forbids showing a conversation to non-participants', function () {
    $me = User::factory()->create();
    $conversation = Conversation::factory()->create(['created_by' => User::factory()]);

    Sanctum::actingAs($me);

    $this->getJson('/api/conversations/'.$conversation->id)->assertForbidden();
});

it('orders conversations by latest message first', function () {
    $me = User::factory()->create();

    $old = Conversation::factory()->direct()->create(['created_by' => $me->id]);
    $old->participants()->attach([$me->id]);
    Message::factory()->create(['conversation_id' => $old->id, 'user_id' => $me->id, 'created_at' => now()->subDay()]);

    $recent = Conversation::factory()->direct()->create(['created_by' => $me->id]);
    $recent->participants()->attach([$me->id]);
    Message::factory()->create(['conversation_id' => $recent->id, 'user_id' => $me->id, 'created_at' => now()]);

    Sanctum::actingAs($me);

    $ids = collect($this->getJson('/api/conversations')->json('data'))->pluck('id');

    expect($ids->first())->toBe($recent->id);
});
