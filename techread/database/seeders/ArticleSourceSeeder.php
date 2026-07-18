<?php

namespace Database\Seeders;

use App\Models\ArticleSource;
use Illuminate\Database\Seeder;

class ArticleSourceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // MVPで初期表示に使う代表的な技術記事サイトを登録する
        $sources = [
            [
                'name' => 'Qiita',
                'base_url' => 'https://qiita.com',
            ],
            [
                'name' => 'Zenn',
                'base_url' => 'https://zenn.dev',
            ],
        ];

        foreach ($sources as $source) {
            // Seederを複数回実行しても同じ取得元が重複しないようにする
            ArticleSource::updateOrCreate(
                ['name' => $source['name']],
                ['base_url' => $source['base_url']]
            );
        }
    }
}
