<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\User;

class MessagePolicy
{
    public function update(User $user, Message $message): bool
    {
        return $message->user_id === $user->id && $message->type === Message::TYPE_TEXT;
    }

    public function delete(User $user, Message $message): bool
    {
        if ($message->user_id === $user->id) {
            return true;
        }

        return $message->conversation->membership()
            ->where('user_id', $user->id)
            ->where('role', 'admin')
            ->exists();
    }
}
