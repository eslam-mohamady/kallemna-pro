<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        return $conversation->hasParticipant($user->id);
    }

    public function sendMessage(User $user, Conversation $conversation): bool
    {
        return $conversation->hasParticipant($user->id);
    }

    public function manageMembers(User $user, Conversation $conversation): bool
    {
        return $conversation->membership()
            ->where('user_id', $user->id)
            ->where('role', 'admin')
            ->exists();
    }
}
