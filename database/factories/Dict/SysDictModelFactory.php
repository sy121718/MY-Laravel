<?php

declare(strict_types=1);

namespace Database\Factories\Dict;

use App\Models\Dict\SysDictModel;
use Illuminate\Database\Eloquent\Factories\Factory;

class SysDictModelFactory extends Factory
{
    protected $model = SysDictModel::class;

    public function definition(): array
    {
        return [
            'dict_name' => fake()->word(),
            'dict_code' => 'dict_' . fake()->unique()->word(),
            'dict_type' => 'default',
            'status' => 1,
            'create_by' => 1,
            'update_by' => null,
            'create_time' => \millisecond(),
            'update_time' => null,
        ];
    }
}
