<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class TestPing implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public string $text = 'ping'
    ) {}

    public function broadcastOn(): array
    {
        return [new Channel('ping')];
    }

    public function broadcastWith(): array
    {
        return [
            'text' => $this->text,
            'sent_at' => now()->toIso8601String(),
        ];
    }
}
