<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Conversation>
 */
class ConversationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'article_id' => Article::factory()->accepted(),
            'buyer_id' => User::factory(),
            'seller_id' => fn (array $attributes) => Article::find($attributes['article_id'])->user_id,
        ];
    }
}
