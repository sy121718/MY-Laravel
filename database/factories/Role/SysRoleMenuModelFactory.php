<?php

declare(strict_types=1);

namespace Database\Factories\Role;

use App\Models\Role\SysRoleMenuModel;
use App\Models\Role\SysRoleModel;
use App\Models\Menu\SysMenusModel;
use Illuminate\Database\Eloquent\Factories\Factory;

class SysRoleMenuModelFactory extends Factory
{
    protected $model = SysRoleMenuModel::class;

    public function definition(): array
    {
        return [
            'role_id' => SysRoleModel::factory(),
            'menu_id' => SysMenusModel::factory(),
            'create_by' => 1,
            'create_time' => \millisecond(),
            'update_time' => null,
        ];
    }
}
