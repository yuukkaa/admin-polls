<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $path = base_path('media/categories.json');
        $items = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);

        foreach ($items as $item) {
            $title = trim($item['title']);
            Category::firstOrCreate(
                ['normalized_title' => Category::normalize($title)],
                ['title' => $title]
            );
        }
    }
}
