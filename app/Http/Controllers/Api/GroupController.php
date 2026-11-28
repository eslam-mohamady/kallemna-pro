<?php

namespace App\Http\Controllers\Api;

use App\Events\MemberJoined;
use App\Events\MemberLeft;
use App\Events\MessageSent;
use App\Http\Controllers\Controller;
use App\Http\Resources\ConversationResource;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;

class GroupController extends Controller
{
    public function addMember(Request $request, Conversation $conversation)
    {
        abort_unless($conversation->isGroup(), 422, 'Members can only be added to groups.');

        $this->authorize('manageMembers', $conversation);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $member = User::findOrFail($validated['user_id']);

        if ($conversation->hasParticipant($member->id)) {
            return response()->json(['message' => 'Already a member'], 409);
        }

        $conversation->participants()->attach($member->id, ['role' => 'member']);

        $this->systemMessage($conversation, $member->name.' joined the group');

        broadcast(new MemberJoined($conversation, $member))->toOthers();

        return new ConversationResource($conversation->fresh(['participants']));
    }

    public function removeMember(Request $request, Conversation $conversation, User $user)
    {
        abort_unless($conversation->isGroup(), 422, 'Members can only be removed from groups.');

        $this->authorize('manageMembers', $conversation);

        abort_unless($conversation->hasParticipant($user->id), 404);

        abort_if($user->id === $request->user()->id, 422, 'Use the leave endpoint to remove yourself.');

        $conversation->participants()->detach($user->id);

        $this->systemMessage($conversation, $user->name.' was removed from the group');

        broadcast(new MemberLeft($conversation, $user->id, $user->name))->toOthers();

        return new ConversationResource($conversation->fresh(['participants']));
    }

    public function leave(Request $request, Conversation $conversation)
    {
        $me = $request->user();

        abort_unless($conversation->hasParticipant($me->id), 403);

        $conversation->participants()->detach($me->id);

        if ($conversation->isGroup()) {
            $this->systemMessage($conversation, $me->name.' left the group');

            broadcast(new MemberLeft($conversation, $me->id, $me->name))->toOthers();
        }

        return response()->json(['message' => 'You left the conversation']);
    }

    public function update(Request $request, Conversation $conversation)
    {
        abort_unless($conversation->isGroup(), 422, 'Only groups can be renamed.');

        $this->authorize('manageMembers', $conversation);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $conversation->update(['name' => $validated['name']]);

        $this->systemMessage($conversation, 'Group renamed to '.$validated['name']);

        return new ConversationResource($conversation->fresh(['participants']));
    }

    private function systemMessage(Conversation $conversation, string $body): void
    {
        $message = $conversation->messages()->create([
            'user_id' => $conversation->created_by,
            'body' => $body,
            'type' => Message::TYPE_SYSTEM,
        ]);

        $message->load('sender');

        broadcast(new MessageSent($message))->toOthers();

        \App\Jobs\SendChatNotification::dispatch($message);
    }
}
