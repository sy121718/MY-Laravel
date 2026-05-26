<?php

declare(strict_types=1);

namespace Database\Factories\Role;

use App\Models\Role\SysRoleModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<SysRoleModel>
 */
class SysRoleModelFactory extends Factory
{
    protected $model = SysRoleModel::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role_name' => '角色_' . $this->faker->unique()->word(),
            'role_code' => 'ROLE_' . $this->faker->unique()->lexify('????'),
            'role_type' => '1', // varchar(20) with default '1'
            'data_scope' => $this->faker->numberBetween(1, 5), // tinyint(4), 1=all, 2=custom, 3=department, 4=department_and_children, 5=self
            'sort_order' => $this->faker->numberBetween(0, 100),
            'status' => 1,
            'remark' => $this->faker->sentence(),
            'create_by' => 1,
            'create_time' => now(),
            'update_by' => null,
            'update_time' => null,
        ];
    }
}
