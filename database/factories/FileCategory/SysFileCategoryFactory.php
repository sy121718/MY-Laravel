<?php

declare(strict_types=1);

namespace Database\Factories\FileCategory;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory
 */
class SysFileCategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_name' => fake()->word(),
            'category_code' => fake()->unique()->regexify('[A-Z]{3,5}[0-9]{2}'),
            'parent_id' => 0,
            'sort_order' => fake()->numberBetween(0, 100),
            'icon' => fake()->optional()->word(),
            'status' => 1,
            'create_by' => 1,
            'update_by' => null,
            'create_time' => now(),
            'update_time' => null,
        ];
    }
}
