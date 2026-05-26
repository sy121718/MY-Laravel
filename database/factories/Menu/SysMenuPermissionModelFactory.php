<?php

declare(strict_types=1);

namespace Database\Factories\Menu;

use App\Models\Menu\SysMenuPermissionModel;
use App\Models\Menu\SysMenusModel;
use App\Models\Permission\SysPermissionDictModel;
use Illuminate\Database\Eloquent\Factories\Factory;

class SysMenuPermissionModelFactory extends Factory
{
    protected $model = SysMenuPermissionModel::class;

    public function definition(): array
    {
        return [
            'menu_id' => SysMenusModel::factory(),
            'permission_id' => SysPermissionDictModel::factory(),
            'create_by' => 1,
            'create_time' => \millisecond(),
            'update_by' => null,
            'update_time' => null,
        ];
    }
}
