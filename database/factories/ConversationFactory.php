<?php

namespace Database\Factories;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ConversationFactory extends Factory
{
    protected $model = Conversation::class;

    public function definition(): array
    {
        return [
            'type' => Conversation::TYPE_GROUP,
            'name' => fake()->words(3, true),
            'created_by' => User::factory(),
        ];
    }

    public function direct(): static
    {
        return $this->state(fn () => [
            'type' => Conversation::TYPE_DIRECT,
            'name' => null,
        ]);
    }
}
