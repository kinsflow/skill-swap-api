<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Skill;
use Illuminate\Database\Seeder;

class SkillSeeder extends Seeder
{
    public function run(): void
    {
        $skills = [
            'web-development' => [
                ['name' => 'JavaScript', 'slug' => 'javascript', 'description' => 'JavaScript programming language'],
                ['name' => 'TypeScript', 'slug' => 'typescript', 'description' => 'TypeScript programming language'],
                ['name' => 'React', 'slug' => 'react', 'description' => 'React.js framework'],
                ['name' => 'Vue.js', 'slug' => 'vue', 'description' => 'Vue.js framework'],
                ['name' => 'Node.js', 'slug' => 'nodejs', 'description' => 'Node.js runtime'],
                ['name' => 'PHP', 'slug' => 'php', 'description' => 'PHP programming language'],
                ['name' => 'Laravel', 'slug' => 'laravel', 'description' => 'Laravel PHP framework'],
                ['name' => 'Python', 'slug' => 'python', 'description' => 'Python programming language'],
                ['name' => 'Django', 'slug' => 'django', 'description' => 'Django Python framework'],
            ],
            'mobile-development' => [
                ['name' => 'Swift', 'slug' => 'swift', 'description' => 'Swift for iOS development'],
                ['name' => 'Kotlin', 'slug' => 'kotlin', 'description' => 'Kotlin for Android development'],
                ['name' => 'React Native', 'slug' => 'react-native', 'description' => 'React Native cross-platform'],
                ['name' => 'Flutter', 'slug' => 'flutter', 'description' => 'Flutter cross-platform framework'],
            ],
            'data-science' => [
                ['name' => 'Machine Learning', 'slug' => 'machine-learning', 'description' => 'ML algorithms and models'],
                ['name' => 'Data Analysis', 'slug' => 'data-analysis', 'description' => 'Data analysis with Python/R'],
                ['name' => 'SQL', 'slug' => 'sql', 'description' => 'SQL database querying'],
            ],
            'ui-ux-design' => [
                ['name' => 'Figma', 'slug' => 'figma', 'description' => 'Figma design tool'],
                ['name' => 'Adobe XD', 'slug' => 'adobe-xd', 'description' => 'Adobe XD design tool'],
                ['name' => 'User Research', 'slug' => 'user-research', 'description' => 'UX research methods'],
            ],
            'european-languages' => [
                ['name' => 'Spanish', 'slug' => 'spanish', 'description' => 'Spanish language'],
                ['name' => 'French', 'slug' => 'french', 'description' => 'French language'],
                ['name' => 'German', 'slug' => 'german', 'description' => 'German language'],
                ['name' => 'Italian', 'slug' => 'italian', 'description' => 'Italian language'],
            ],
            'asian-languages' => [
                ['name' => 'Japanese', 'slug' => 'japanese', 'description' => 'Japanese language'],
                ['name' => 'Mandarin Chinese', 'slug' => 'mandarin', 'description' => 'Mandarin Chinese language'],
                ['name' => 'Korean', 'slug' => 'korean', 'description' => 'Korean language'],
            ],
            'music' => [
                ['name' => 'Piano', 'slug' => 'piano', 'description' => 'Piano playing'],
                ['name' => 'Guitar', 'slug' => 'guitar', 'description' => 'Guitar playing'],
                ['name' => 'Music Theory', 'slug' => 'music-theory', 'description' => 'Music theory fundamentals'],
            ],
            'business' => [
                ['name' => 'Marketing', 'slug' => 'marketing', 'description' => 'Digital marketing'],
                ['name' => 'Project Management', 'slug' => 'project-management', 'description' => 'Project management methodologies'],
                ['name' => 'Public Speaking', 'slug' => 'public-speaking', 'description' => 'Presentation skills'],
            ],
        ];

        foreach ($skills as $categorySlug => $categorySkills) {
            $category = Category::where('slug', $categorySlug)->first();
            
            if (!$category) {
                continue;
            }

            foreach ($categorySkills as $skillData) {
                Skill::create([
                    ...$skillData,
                    'category_id' => $category->id,
                    'is_active' => true,
                ]);
            }
        }
    }
}
