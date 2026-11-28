<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ConversationResource;
use App\Models\Conversation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConversationController extends Controller
{
    public function index(Request $request)
    {
        $conversations = $request->user()
            ->conversations()
            ->with(['participants', 'latestMessage.sender'])
            ->withMax('messages', 'created_at')
            ->orderByDesc('messages_max_created_at')
            ->get();

        return ConversationResource::collection($conversations);
    }

    public function show(Request $request, Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $conversation->load(['participants', 'latestMessage.sender']);

        return new ConversationResource($conversation);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => ['required', 'in:direct,group'],
            'user_id' => ['required_if:type,direct', 'integer', 'exists:users,id'],
            'name' => ['required_if:type,group', 'nullable', 'string', 'max:255'],
            'user_ids' => ['required_if:type,group', 'array', 'min:2'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $me = $request->user();

        if ($validated['type'] === 'direct') {
            $otherId = (int) $validated['user_id'];

            abort_if($otherId === $me->id, 422, 'Cannot start a direct conversation with yourself.');

            $existing = Conversation::findDirectBetween($me->id, $otherId);

            if ($existing) {
                $existing->load(['participants', 'latestMessage.sender']);

                return new ConversationResource($existing);
            }

            $conversation = DB::transaction(function () use ($me, $otherId) {
                $conversation = Conversation::create([
                    'type' => Conversation::TYPE_DIRECT,
                    'created_by' => $me->id,
                ]);

                $conversation->participants()->attach([
                    $me->id => ['role' => 'member'],
                    $otherId => ['role' => 'member'],
                ]);

                return $conversation;
            });
        } else {
            $conversation = DB::transaction(function () use ($me, $validated) {
                $conversation = Conversation::create([
                    'type' => Conversation::TYPE_GROUP,
                    'name' => $validated['name'],
                    'created_by' => $me->id,
                ]);

                $memberIds = collect($validated['user_ids'])
                    ->push($me->id)
                    ->unique()
                    ->mapWithKeys(fn ($id) => [$id => [
                        'role' => $id === $me->id ? 'admin' : 'member',
                    ]])
                    ->all();

                $conversation->participants()->attach($memberIds);

                return $conversation;
            });
        }

        $conversation->load(['participants', 'latestMessage.sender']);

        return (new ConversationResource($conversation))
            ->response()
            ->setStatusCode(201);
    }

    public function mute(Request $request, Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $validated = $request->validate([
            'muted' => ['required', 'boolean'],
        ]);

        $conversation->participants()->updateExistingPivot($request->user()->id, [
            'muted_at' => $validated['muted'] ? now() : null,
        ]);

        return response()->json(['muted' => $validated['muted']]);
    }
}
