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
            // テストデータでも実在しそうな取得元名を使い、画面表示を確認しやすくする
            'name' => fake()->unique()->randomElement(['Qiita', 'Zenn', 'Dev.to', 'Hatena Blog']),
            'base_url' => fake()->url(),
        ];
    }
}
