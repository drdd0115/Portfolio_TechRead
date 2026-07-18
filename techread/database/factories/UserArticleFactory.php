<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\User;
use App\Models\UserArticle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserArticle>
 */
class UserArticleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // ユーザー別状態の分岐をテストで扱いやすいよう、実際のstatus候補から生成する
        $status = fake()->randomElement([
            'unselected',
            'accepted',
            'pending',
            'rejected',
        ]);

        return [
            'user_id' => User::factory(),
            'article_id' => Article::factory(),
            // 未判断の記事は意思決定メモを持たない状態に寄せる
            'memo' => $status === 'unselected' ? null : fake()->sentence(),
            'is_favorite' => fake()->boolean(20),
            'status' => $status,
            'read_status' => fake()->randomElement(['unread', 'read']),
            'decided_at' => $status === 'unselected' ? null : now(),
            'read_at' => fake()->optional()->dateTimeBetween('-7 days', 'now'),
        ];
    }
}
