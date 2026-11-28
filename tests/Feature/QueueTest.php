<?php

use App\Jobs\GenerateThumbnail;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

it('queues thumbnail generation instead of running it in the request', function () {
    Storage::fake('public');
    Queue::fake();

    $me = User::factory()->create();
    $conversation = Conversation::factory()->direct()->create(['created_by' => $me->id]);
    $conversation->participants()->attach([$me->id]);

    Sanctum::actingAs($me);

    $this->postJson('/api/conversations/'.$conversation->id.'/media', [
        'file' => UploadedFile::fake()->image('photo.jpg'),
    ])->assertCreated();

    Queue::assertPushed(GenerateThumbnail::class);
});

it('does not queue a thumbnail for non-image files', function () {
    Storage::fake('public');
    Queue::fake();

    $me = User::factory()->create();
    $conversation = Conversation::factory()->direct()->create(['created_by' => $me->id]);
    $conversation->participants()->attach([$me->id]);

    Sanctum::actingAs($me);

    $this->postJson('/api/conversations/'.$conversation->id.'/media', [
        'file' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
    ])->assertCreated();

    Queue::assertNotPushed(GenerateThumbnail::class);
});

it('generates the thumbnail when the job runs', function () {
    Storage::fake('public');

    $me = User::factory()->create();
    $conversation = Conversation::factory()->direct()->create(['created_by' => $me->id]);
    $conversation->participants()->attach([$me->id]);

    Sanctum::actingAs($me);

    $response = $this->postJson('/api/conversations/'.$conversation->id.'/media', [
        'file' => UploadedFile::fake()->image('photo.jpg', 900, 900),
    ])->assertCreated();

    $message = \App\Models\Message::find($response->json('id'));

    (new GenerateThumbnail($message))->handle(new \App\Services\MediaService());

    expect($message->fresh()->media_thumb_path)->not->toBeNull();
});
