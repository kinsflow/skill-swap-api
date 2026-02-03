<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Programming',
                'slug' => 'programming',
                'description' => 'Software development and coding skills',
                'icon' => 'code',
                'children' => [
                    ['name' => 'Web Development', 'slug' => 'web-development', 'icon' => 'globe'],
                    ['name' => 'Mobile Development', 'slug' => 'mobile-development', 'icon' => 'smartphone'],
                    ['name' => 'Data Science', 'slug' => 'data-science', 'icon' => 'chart'],
                    ['name' => 'DevOps', 'slug' => 'devops', 'icon' => 'server'],
                ],
            ],
            [
                'name' => 'Design',
                'slug' => 'design',
                'description' => 'Visual and user experience design',
                'icon' => 'palette',
                'children' => [
                    ['name' => 'UI/UX Design', 'slug' => 'ui-ux-design', 'icon' => 'layout'],
                    ['name' => 'Graphic Design', 'slug' => 'graphic-design', 'icon' => 'image'],
                    ['name' => '3D Design', 'slug' => '3d-design', 'icon' => 'box'],
                ],
            ],
            [
                'name' => 'Languages',
                'slug' => 'languages',
                'description' => 'Foreign language learning',
                'icon' => 'message-circle',
                'children' => [
                    ['name' => 'European Languages', 'slug' => 'european-languages', 'icon' => 'flag'],
                    ['name' => 'Asian Languages', 'slug' => 'asian-languages', 'icon' => 'flag'],
                ],
            ],
            [
                'name' => 'Music',
                'slug' => 'music',
                'description' => 'Musical instruments and theory',
                'icon' => 'music',
            ],
            [
                'name' => 'Business',
                'slug' => 'business',
                'description' => 'Business and entrepreneurship skills',
                'icon' => 'briefcase',
            ],
        ];

        foreach ($categories as $index => $categoryData) {
            $children = $categoryData['children'] ?? [];
            unset($categoryData['children']);

            $category = Category::create([
                ...$categoryData,
                'sort_order' => $index,
            ]);

            foreach ($children as $childIndex => $childData) {
                Category::create([
                    ...$childData,
                    'parent_id' => $category->id,
                    'sort_order' => $childIndex,
                ]);
            }
        }
    }
}
