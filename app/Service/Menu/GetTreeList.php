<?php
declare(strict_types=1);

namespace App\Service\Menu;

use App\Models\Menu\SysMenusModel;

class GetTreeList
{
    public function __construct(
        protected SysMenusModel $menuModel
    ) {}

    /**
     * 获取菜单树状列表（用于后台管理）
     */
    public function handle(array $data = []): array
    {
        $search = $data['search'] ?? null;

        $menus = $this->menuModel
            ->with(['creator', 'permissions'])
            ->filter($data)
            ->when($search, fn($q) => $q->whereAny($this->menuModel->getSearchableFields(), 'like', "%{$search}%"))
            ->sort($data)
            ->get();

        return $menus->isEmpty() ? [] : $this->menuModel->buildTree($menus->toArray());
    }
}
