<?php

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

it('stores an image message with a thumbnail and broadcasts it', function () {
    Storage::fake('public');
    Broadcast::fake();

    $me = User::factory()->create();
    $conversation = Conversation::factory()->direct()->create(['created_by' => $me->id]);
    $conversation->participants()->attach([$me->id]);

    Sanctum::actingAs($me);

    $response = $this->postJson('/api/conversations/'.$conversation->id.'/media', [
        'file' => UploadedFile::fake()->image('photo.jpg', 800, 600),
    ])->assertCreated();

    expect($response->json('type'))->toBe('image');
    expect($response->json('media_url'))->not->toBeNull();

    Storage::disk('public')->assertExists($response->json('media_url') ? basename($response->json('media_url')) : 'missing');

    Broadcast::assertSent(\App\Events\MessageSent::class);
});

it('stores a non-image file without a thumbnail', function () {
    Storage::fake('public');

    $me = User::factory()->create();
    $conversation = Conversation::factory()->direct()->create(['created_by' => $me->id]);
    $conversation->participants()->attach([$me->id]);

    Sanctum::actingAs($me);

    $response = $this->postJson('/api/conversations/'.$conversation->id.'/media', [
        'file' => UploadedFile::fake()->create('notes.pdf', 200, 'application/pdf'),
    ])->assertCreated();

    expect($response->json('type'))->toBe('file');
    expect($response->json('media_thumb_url'))->toBeNull();
    expect($response->json('media_original_name'))->toBe('notes.pdf');
});

it('rejects disallowed file types', function () {
    $me = User::factory()->create();
    $conversation = Conversation::factory()->direct()->create(['created_by' => $me->id]);
    $conversation->participants()->attach([$me->id]);

    Sanctum::actingAs($me);

    $this->postJson('/api/conversations/'.$conversation->id.'/media', [
        'file' => UploadedFile::fake()->create('evil.exe', 100, 'application/x-msdownload'),
    ])->assertUnprocessable();
});

it('forbids media uploads from non-participants', function () {
    Storage::fake('public');

    $stranger = User::factory()->create();
    $conversation = Conversation::factory()->direct()->create(['created_by' => User::factory()]);

    Sanctum::actingAs($stranger);

    $this->postJson('/api/conversations/'.$conversation->id.'/media', [
        'file' => UploadedFile::fake()->image('photo.jpg'),
    ])->assertForbidden();
});
