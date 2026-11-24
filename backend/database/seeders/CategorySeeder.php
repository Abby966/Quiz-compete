<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'National Exam',
                'slug' => 'national-exam',
                'description' => 'Prepare and compete in national examinations.',
            ],
            [
                'name' => 'General Knowledge',
                'slug' => 'general-knowledge',
                'description' => 'Challenge your general knowledge.',
            ],
            [
                'name' => 'Football',
                'slug' => 'football',
                'description' => 'Test your football knowledge.',
            ],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}