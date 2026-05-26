<?php

declare(strict_types=1);

namespace Database\Factories\Permission;

use App\Models\Permission\SysPermissionDictModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<SysPermissionDictModel>
 */
class SysPermissionDictModelFactory extends Factory
{
    protected $model = SysPermissionDictModel::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'perm_name' => '权限_' . $this->faker->unique()->word(),
            'perm_code' => 'PERM_' . $this->faker->unique()->lexify('????'),
            'parent_id' => 0,
            'api_path' => '/' . $this->faker->word(),
            'http_method' => $this->faker->randomElement(['GET', 'POST', 'PUT', 'DELETE']),
            'controller_method' => $this->faker->word() . '@' . $this->faker->word(),
            'is_public' => $this->faker->numberBetween(0, 1),
            'rate_limit' => $this->faker->numberBetween(0, 100),
            'route_priority' => $this->faker->numberBetween(0, 100),
            'remark' => $this->faker->sentence(),
            'status' => 1,
            'create_by' => 1,
            'create_time' => now(),
            'update_by' => null,
            'update_time' => null,
        ];
    }
}
