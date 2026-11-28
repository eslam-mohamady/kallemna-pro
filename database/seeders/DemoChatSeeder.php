<?php

namespace Database\Seeders;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoChatSeeder extends Seeder
{
    public function run(): void
    {
        $islam = User::factory()->create([
            'name' => 'Islam',
            'email' => 'islam@kallimna.test',
        ]);

        $friends = collect(['Ahmed', 'Mona', 'Sara', 'Omar'])->map(
            fn ($name) => User::factory()->create([
                'name' => $name,
                'email' => strtolower($name).'@kallimna.test',
            ])
        );

        // Two direct conversations with history.
        foreach ($friends->take(2) as $friend) {
            $conversation = Conversation::factory()->direct()->create([
                'created_by' => $islam->id,
            ]);
            $conversation->participants()->attach([
                $islam->id => ['role' => 'member'],
                $friend->id => ['role' => 'member'],
            ]);

            foreach (range(1, 30) as $i) {
                Message::factory()->create([
                    'conversation_id' => $conversation->id,
                    'user_id' => $i % 2 === 0 ? $islam->id : $friend->id,
                    'created_at' => now()->subHours(30 - $i),
                ]);
            }
        }

        // One group with everyone.
        $group = Conversation::factory()->create([
            'name' => 'فريق العمل',
            'created_by' => $islam->id,
        ]);
        $group->participants()->attach(
            $friends->mapWithKeys(fn ($u) => [$u->id => ['role' => 'member']])
                ->put($islam->id, ['role' => 'admin'])
                ->all()
        );

        foreach (range(1, 50) as $i) {
            Message::factory()->create([
                'conversation_id' => $group->id,
                'user_id' => $friends->random()->id,
                'created_at' => now()->subMinutes(50 - $i),
            ]);
        }
    }
}
