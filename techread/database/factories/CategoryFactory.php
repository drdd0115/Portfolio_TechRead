<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // カテゴリ絞り込みテストで扱いやすい技術カテゴリ名を生成する
            'name' => fake()->unique()->randomElement([
                'PHP',
                'Laravel',
                'React',
                'TypeScript',
                'JavaScript',
                'Docker',
                'AWS',
                'PostgreSQL',
            ]),
        ];
    }
}
