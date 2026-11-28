<?php

namespace App\Http\Controllers\Api;

use App\Events\MessageSent;
use App\Http\Controllers\Controller;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\MediaService;
use Illuminate\Http\Request;

class MediaController extends Controller
{
    public function store(Request $request, Conversation $conversation, MediaService $media)
    {
        $this->authorize('sendMessage', $conversation);

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:10240',
                'mimes:jpg,jpeg,png,webp,gif,pdf,txt,zip'],
            'body' => ['nullable', 'string', 'max:1000'],
        ]);

        $file = $validated['file'];
        $isImage = str_starts_with($file->getMimeType() ?? '', 'image/');

        $path = $media->store($file);

        $message = $conversation->messages()->create([
            'user_id' => $request->user()->id,
            'body' => $validated['body'] ?? null,
            'type' => $isImage ? Message::TYPE_IMAGE : Message::TYPE_FILE,
            'media_path' => $path,
            'media_mime' => $file->getMimeType(),
            'media_original_name' => $file->getClientOriginalName(),
            'media_size' => $file->getSize(),
        ]);

        if ($isImage) {
            // Part 12: thumbnail generation moved off the request path.
            // The message broadcasts immediately; the thumbnail follows and
            // appears on the next render (documented trade-off).
            \App\Jobs\GenerateThumbnail::dispatch($message)->onQueue('default');
        }

        $message->load(['sender', 'receipts']);

        broadcast(new MessageSent($message))->toOthers();

        \App\Jobs\SendChatNotification::dispatch($message);

        return (new MessageResource($message))
            ->response()
            ->setStatusCode(201);
    }
}
