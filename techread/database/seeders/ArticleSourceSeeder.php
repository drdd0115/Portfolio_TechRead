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
            ArticleSource::updateOrCreate(
                ['name' => $source['name']],
                ['base_url' => $source['base_url']]
            );
        }
    }
}
