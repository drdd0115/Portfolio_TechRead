<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\ArticleSource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // source_id未指定のテストでも記事を単独で作れるよう取得元も生成する
            'source_id' => ArticleSource::factory(),
            'title' => fake()->sentence(8),
            'summary' => fake()->paragraph(),
            'url' => fake()->unique()->url(),
            'published_at' => fake()->dateTimeBetween('-30 days', 'now'),
            'fetched_at' => now(),
        ];
    }
}
