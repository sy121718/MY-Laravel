<?php

declare(strict_types=1);

namespace Database\Factories\Dict;

use App\Models\Dict\SysDictItemModel;
use App\Models\Dict\SysDictModel;
use Illuminate\Database\Eloquent\Factories\Factory;

class SysDictItemModelFactory extends Factory
{
    protected $model = SysDictItemModel::class;

    public function definition(): array
    {
        return [
            'dict_id' => SysDictModel::factory(),
            'item_label' => fake()->word(),
            'item_value' => fake()->word(),
            'sort_order' => fake()->numberBetween(1, 100),
            'status' => 1,
            'create_by' => 1,
            'create_time' => \millisecond(),
            'update_by' => null,
            'update_time' => null,
        ];
    }
}
