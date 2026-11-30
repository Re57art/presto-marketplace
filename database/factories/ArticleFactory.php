<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->words(3, true),
            'city' => fake()->city(),
            'description' => fake()->paragraph(),
            'price' => fake()->randomFloat(2, 1, 500),
            'delivery_shipping' => false,
            'category_id' => Category::factory(),
            'user_id' => User::factory(),
        ];
    }

    public function accepted(): static
    {
        return $this->state(fn () => ['is_accepted' => true]);
    }

    public function rejected(): static
    {
        return $this->state(fn () => ['is_accepted' => false]);
    }
}
