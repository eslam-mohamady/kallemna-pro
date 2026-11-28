<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MessageResource;
use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function index(Request $request, Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $messages = $conversation->messages()
            ->with(['sender', 'receipts'])
            ->orderByDesc('id')
            ->cursorPaginate(20);

        return MessageResource::collection($messages);
    }

    public function store(Request $request, Conversation $conversation)
    {
        $this->authorize('sendMessage', $conversation);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'client_message_id' => ['nullable', 'string', 'max:64'],
        ]);

        // Idempotency: a retried send with the same client id returns the
        // original message instead of creating a duplicate (part 14).
        if (! empty($validated['client_message_id'])) {
            $existing = $conversation->messages()
                ->where('client_message_id', $validated['client_message_id'])
                ->first();

            if ($existing) {
                return new MessageResource($existing->load('sender'));
            }
        }

        $message = $conversation->messages()->create([
            'user_id' => $request->user()->id,
            'client_message_id' => $validated['client_message_id'] ?? null,
            'body' => $validated['body'],
            'type' => Message::TYPE_TEXT,
        ]);

        $message->load('sender');

        broadcast(new MessageSent($message))->toOthers();

        \App\Jobs\SendChatNotification::dispatch($message);

        return (new MessageResource($message))
            ->response()
            ->setStatusCode(201);
    }

    public function search(Request $request, Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $query = $conversation->messages()
            ->with('sender')
            ->whereNotNull('body');

        // MySQL uses the FULLTEXT index; sqlite (tests) falls back to LIKE.
        if (\Illuminate\Support\Facades\DB::connection()->getDriverName() === 'mysql') {
            $query->whereFullText('body', $validated['q']);
        } else {
            $query->where('body', 'like', '%'.$validated['q'].'%');
        }

        return MessageResource::collection(
            $query->orderByDesc('id')->limit(50)->get()
        );
    }

    public function update(Request $request, Message $message)
    {
        $this->authorize('update', $message);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $message->update([
            'body' => $validated['body'],
            'edited_at' => now(),
        ]);

        return new MessageResource($message->load('sender'));
    }

    public function destroy(Request $request, Message $message)
    {
        $this->authorize('delete', $message);

        $message->delete();

        return response()->json(['message' => 'Message deleted']);
    }
}
