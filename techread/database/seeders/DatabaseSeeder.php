<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // ローカル確認用に、毎回同じメールアドレスでログインできるユーザーを用意する
        User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => Hash::make('password'),
            ]
        );

        // 一覧・詳細画面をすぐ確認できるよう、MVPで必要なマスタと記事を投入する
        $this->call([
            ArticleSourceSeeder::class,
            CategorySeeder::class,
            ArticleSeeder::class,
        ]);
    }
}
