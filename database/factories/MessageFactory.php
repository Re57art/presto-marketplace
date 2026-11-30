<?php

namespace Database\Factories;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Message>
 */
class MessageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'conversation_id' => Conversation::factory(),
            'sender_id' => fn (array $attributes) => Conversation::find($attributes['conversation_id'])->buyer_id,
            'body' => fake()->sentence(),
        ];
    }

    public function offer(float $amount, string $status = Message::OFFER_PENDING): static
    {
        return $this->state(fn () => [
            'body' => null,
            'offer_amount' => $amount,
            'offer_status' => $status,
        ]);
    }

    public function read(): static
    {
        return $this->state(fn () => ['read_at' => now()]);
    }
}
