<?php
declare(strict_types=1);

namespace App\Services\System\demo\Actions;

use App\Services\System\demo\Repositories\MenuRepositoryInterface;
use App\Services\System\demo\DTO\MenuTreeDTO;
use App\Models\System\SysMenusModel;
use Illuminate\Support\Collection;

/**
 * 获取菜单树状结构 - 单一职责Action
 */
class GetMenuTreeAction
{
    public function __construct(
        private MenuRepositoryInterface $menuRepository,
        private SysMenusModel $menuModel  // 直接注入Model使用BaseModel方法
    ) {}

    /**
     * 执行获取菜单树状结构
     */
    public function execute(array $params = []): MenuTreeDTO
    {
        // 直接使用Model的BaseModel方法
        $whereConditions = $this->menuModel->parseWhere($params);
        $orderConditions = $this->menuModel->parseOrder($params);
        $searchKeyword = $params['search'] ?? null;

        // 获取所有菜单数据
        $menus = $this->menuRepository->getAllWithRelations(
            $whereConditions,
            $orderConditions,
            $searchKeyword
        );

        // 直接使用Model构建树状结构
        $treeStructure = $this->menuModel->buildTree($menus->toArray());

        return new MenuTreeDTO(
            total: $menus->count(),
            items: $treeStructure,
            params: $params
        );
    }
}