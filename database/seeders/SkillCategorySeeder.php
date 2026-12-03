<?php

namespace Database\Seeders;

use App\Models\SkillCategory;
use Illuminate\Database\Seeder;

class SkillCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'design' => 'Design',
            'languages' => 'Languages',
            'programming' => 'Programming',
        ];

        foreach ($categories as $slug => $name) {
            SkillCategory::firstOrCreate(['slug' => $slug], ['name' => $name]);
        }
    }
}
