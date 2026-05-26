<?php

declare(strict_types=1);

namespace Database\Factories\Admin;

use App\Models\Admin\SysAdminModel;
use App\Models\Admin\SysAdminRoleModel;
use App\Models\Role\SysRoleModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<SysAdminRoleModel>
 */
class SysAdminRoleModelFactory extends Factory
{
    protected $model = SysAdminRoleModel::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'admin_id' => SysAdminModel::factory(),
            'role_id' => SysRoleModel::factory(),
        ];
    }
}
