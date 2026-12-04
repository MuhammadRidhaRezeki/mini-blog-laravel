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
        $categories = [
            ['name' => 'Laravel', 'description' => 'Framework, Eloquent, Blade and the Laravel ecosystem.'],
            ['name' => 'PHP', 'description' => 'The language underneath: features, patterns and tooling.'],
            ['name' => 'Web Development', 'description' => 'Frontend, HTTP, databases and shipping real sites.'],
            ['name' => 'Tutorial', 'description' => 'Step-by-step guides you can follow along with.'],
            ['name' => 'Notes', 'description' => 'Short notes, links and things worth remembering.'],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}
