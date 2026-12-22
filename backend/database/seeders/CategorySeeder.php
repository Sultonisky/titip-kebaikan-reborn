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
        foreach ([
            ['slug' => 'santunan', 'name' => 'Santunan'],
            ['slug' => 'pendidikan', 'name' => 'Pendidikan'],
            ['slug' => 'pembangunan', 'name' => 'Pembangunan'],
            ['slug' => 'bantuan', 'name' => 'Bantuan'],
            ['slug' => 'lainnya', 'name' => 'Lainnya'],
            ['slug' => 'kotak_amal', 'name' => 'Kotak Amal'],
        ] as $category) {
            Category::query()->firstOrCreate(
                ['slug' => $category['slug']],
                ['name' => $category['name'], 'is_active' => true],
            );
        }
    }
}
