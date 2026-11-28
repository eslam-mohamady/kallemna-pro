<?php

use App\Models\Conversation;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('finds messages by keyword inside a conversation', function () {
    [$a, $b] = User::factory()->count(2)->create();
    $conversation = Conversation::factory()->direct()->create(['created_by' => $a->id]);
    $conversation->participants()->attach([$a->id, $b->id]);

    $conversation->messages()->create(['user_id' => $a->id, 'body' => 'the meeting is on Sunday']);
    $conversation->messages()->create(['user_id' => $b->id, 'body' => 'totally unrelated words']);
    $conversation->messages()->create(['user_id' => $a->id, 'body' => 'bring the meeting notes']);

    Sanctum::actingAs($a);

    $response = $this->getJson('/api/conversations/'.$conversation->id.'/search?q=meeting');

    $response->assertOk();
    expect(collect($response->json('data'))->pluck('body'))
        ->toContain('the meeting is on Sunday')
        ->toContain('bring the meeting notes')
        ->not->toContain('totally unrelated words');
});

it('rejects search from non-participants', function () {
    [$a, $b, $outsider] = User::factory()->count(3)->create();
    $conversation = Conversation::factory()->direct()->create(['created_by' => $a->id]);
    $conversation->participants()->attach([$a->id, $b->id]);

    Sanctum::actingAs($outsider);

    $this->getJson('/api/conversations/'.$conversation->id.'/search?q=meeting')
        ->assertForbidden();
});

it('dedupes retried sends with the same client_message_id', function () {
    [$a, $b] = User::factory()->count(2)->create();
    $conversation = Conversation::factory()->direct()->create(['created_by' => $a->id]);
    $conversation->participants()->attach([$a->id, $b->id]);

    Sanctum::actingAs($a);

    $payload = ['body' => 'hello', 'client_message_id' => 'abc-123'];

    $first = $this->postJson('/api/conversations/'.$conversation->id.'/messages', $payload)
        ->assertCreated();
    $second = $this->postJson('/api/conversations/'.$conversation->id.'/messages', $payload)
        ->assertOk();

    expect($conversation->messages()->where('body', 'hello')->count())->toBe(1)
        ->and($second->json('id'))->toBe($first->json('id'));
});

it('rate limits message sending', function () {
    [$a, $b] = User::factory()->count(2)->create();
    $conversation = Conversation::factory()->direct()->create(['created_by' => $a->id]);
    $conversation->participants()->attach([$a->id, $b->id]);

    Sanctum::actingAs($a);

    $statuses = [];
    for ($i = 0; $i < 61; $i++) {
        $statuses[] = $this->postJson('/api/conversations/'.$conversation->id.'/messages', [
            'body' => 'msg '.$i,
            'client_message_id' => 'rl-'.$i,
        ])->status();
    }

    expect($statuses)->toContain(429);
});
