<?php

namespace App\Jobs;

use App\Models\Message;
use App\Notifications\NewChatMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

class SendChatNotification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Message $message
    ) {}

    public function handle(): void
    {
        $recipients = $this->message->conversation
            ->participants()
            ->where('users.id', '!=', $this->message->user_id)
            ->wherePivotNull('muted_at')
            ->get();

        Notification::send($recipients, new NewChatMessage($this->message));
    }
}
