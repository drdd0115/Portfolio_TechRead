<?php

namespace Database\Factories;

use App\Models\ArticleSource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArticleSource>
 */
class ArticleSourceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['Qiita', 'Zenn', 'Dev.to', 'Hatena Blog']),
            'base_url' => fake()->url(),
        ];
    }
}
