<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Book>
 */
class BookFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'BK-'.strtoupper(Str::random(6)),
            'title' => ucfirst(fake()->words(3, true)),
            'author' => fake()->name(),
            'publisher' => fake()->company(),
            'year' => fake()->numberBetween(2000, 2026),
            'stock' => fake()->numberBetween(1, 5),
            'category_id' => Category::factory(),
        ];
    }
}
