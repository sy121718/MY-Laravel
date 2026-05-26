<?php

declare(strict_types=1);

namespace Database\Factories\Config;

use App\Models\Config\SysConfigModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<SysConfigModel>
 */
class SysConfigModelFactory extends Factory
{
    protected $model = SysConfigModel::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'group_key' => 'config_' . $this->faker->unique()->word(),
            'group_name' => '配置组_' . $this->faker->word(),
            'config_data' => [
                'key1' => $this->faker->word(),
                'key2' => $this->faker->randomNumber(),
            ],
            'remark' => $this->faker->sentence(),
            'status' => 1,
            'create_by' => 1,
            'create_time' => now(),
            'update_by' => null,
            'update_time' => null,
        ];
    }
}
