<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // MVPのカテゴリ絞り込みで使う代表的な技術カテゴリを登録する
        $categoryNames = [
            'PHP',
            'Laravel',
            'React',
            'TypeScript',
            'JavaScript',
            'Docker',
            'AWS',
            'PostgreSQL',
            'Git',
            'API',
        ];

        foreach ($categoryNames as $name) {
            // Seeder再実行時にカテゴリが重複しないよう名前をキーにする
            Category::updateOrCreate(['name' => $name]);
        }
    }
}
