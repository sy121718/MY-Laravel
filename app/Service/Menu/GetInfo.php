<?php
declare(strict_types=1);

namespace App\Service\Menu;

use App\Models\Menu\SysMenusModel;

class GetInfo
{
    public function __construct(
        protected SysMenusModel $menuModel
    ) {}

    /**
     * 根据ID获取菜单详情
     */
    public function handle($id): array
    {
        $menu = $this->menuModel
            ->with(['creator', 'updater', 'permissions'])
            ->find($id);

        !$menu && paramError('菜单不存在');
        return $menu->toArray();
    }
}
