<?php

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;
use Laravel\Sanctum\Sanctum;

function groupWith(User $admin, array $members = []): Conversation
{
    $group = Conversation::factory()->create(['created_by' => $admin->id]);
    $group->participants()->attach([
        $admin->id => ['role' => 'admin'],
        ...collect($members)->mapWithKeys(fn ($m) => [$m->id => ['role' => 'member']])->all(),
    ]);

    return $group;
}

it('lets an admin add a member and broadcasts it', function () {
    Broadcast::fake();

    $admin = User::factory()->create();
    $newcomer = User::factory()->create();
    $group = groupWith($admin);

    Sanctum::actingAs($admin);

    $this->postJson('/api/conversations/'.$group->id.'/members', [
        'user_id' => $newcomer->id,
    ])->assertOk();

    expect($group->hasParticipant($newcomer->id))->toBeTrue();

    $this->assertDatabaseHas('messages', [
        'conversation_id' => $group->id,
        'type' => 'system',
    ]);

    Broadcast::assertSent(\App\Events\MemberJoined::class);
});

it('forbids non-admins from adding members', function () {
    $admin = User::factory()->create();
    $member = User::factory()->create();
    $group = groupWith($admin, [$member]);

    Sanctum::actingAs($member);

    $this->postJson('/api/conversations/'.$group->id.'/members', [
        'user_id' => User::factory()->create()->id,
    ])->assertForbidden();
});

it('rejects adding the same member twice', function () {
    $admin = User::factory()->create();
    $member = User::factory()->create();
    $group = groupWith($admin, [$member]);

    Sanctum::actingAs($admin);

    $this->postJson('/api/conversations/'.$group->id.'/members', [
        'user_id' => $member->id,
    ])->assertConflict();
});

it('lets a member leave and writes a system message', function () {
    Broadcast::fake();

    $admin = User::factory()->create();
    $member = User::factory()->create();
    $group = groupWith($admin, [$member]);

    Sanctum::actingAs($member);

    $this->postJson('/api/conversations/'.$group->id.'/leave')->assertOk();

    expect($group->fresh()->hasParticipant($member->id))->toBeFalse();

    $this->assertDatabaseHas('messages', [
        'conversation_id' => $group->id,
        'type' => 'system',
        'body' => $member->name.' left the group',
    ]);
});

it('lets an admin rename the group', function () {
    $admin = User::factory()->create();
    $group = groupWith($admin);

    Sanctum::actingAs($admin);

    $this->putJson('/api/conversations/'.$group->id, [
        'name' => 'New Name',
    ])->assertOk()->assertJsonPath('name', 'New Name');
});
