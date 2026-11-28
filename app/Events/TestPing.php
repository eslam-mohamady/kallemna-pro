<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

class TestPing implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public string $text = 'ping'
    ) {}

    public function onQueue(): string
    {
        return 'broadcasts';
    }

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
