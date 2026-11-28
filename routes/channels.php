<?php

use App\Models\Conversation;
use Illuminate\Support\Facades\Broadcast;

// Part 5 demo channel: open to everyone.
Broadcast::channel('ping', fn ($user) => true);

// Part 6 secures one private channel per conversation.
Broadcast::channel('conversations.{conversationId}', function ($user, int $conversationId) {
    $conversation = Conversation::find($conversationId);

    return $conversation && $conversation->hasParticipant($user->id);
});
