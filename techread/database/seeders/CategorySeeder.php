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
            Category::updateOrCreate(['name' => $name]);
        }
    }
}
