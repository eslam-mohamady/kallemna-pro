<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Event;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // No Vite build in tests.
        $this->withoutVite();

        // No Reverb server in tests: broadcast events are faked, but the reverb
        // driver stays active so /broadcasting/auth really checks channel rules.
        Event::fake([
            \App\Events\MessageSent::class,
            \App\Events\MemberJoined::class,
            \App\Events\MemberLeft::class,
            \App\Events\MessageDelivered::class,
            \App\Events\MessagesRead::class,
            \App\Events\TestPing::class,
            \Illuminate\Notifications\Events\BroadcastNotificationCreated::class,
        ]);
    }
}
