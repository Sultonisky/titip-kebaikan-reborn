<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Gallery;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Gallery>
 */
class GalleryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'title' => fake()->words(4, true),
            'slug' => Str::slug(fake()->unique()->sentence(3)),
            'date' => fake()->date(),
            'cover_path' => 'galleries/sample-gallery-cover.jpg',
            'type' => 'photo',
            'video_url' => null,
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
