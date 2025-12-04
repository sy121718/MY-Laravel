<?php
declare(strict_types=1);

namespace App\Services\System\demo\Controllers;

use App\Http\Controllers\Controller;
use App\Services\System\demo\Requests\MenuRequest;
use App\Services\System\demo\MenuServiceRefactored;

/**
 * 菜单管理控制器 - DDD架构最佳实践
 *
 * 架构特点：
 * 1. 极简化Controller - 只处理HTTP请求和响应
 * 2. Service返回数组 - Controller无需数据转换
 * 3. 无异常捕获 - Laravel全局异常处理器负责
 * 4. 职责单一 - Controller专注HTTP层面
 */
class MenuController extends Controller
{
    public function __construct(
        private readonly MenuServiceRefactored $menuService
    ) {}

    /**
     * 获取菜单树状列表
     */
    public function getTreeList(MenuRequest $request): \Illuminate\Http\JsonResponse
    {
        $treeData = $this->menuService->getTreeList($request->validated());

        return success('获取菜单列表成功', [
            'tree' => $treeData,
            'total' => count($this->flattenTree($treeData))
        ]);
    }

    /**
     * 获取菜单详情
     */
    public function show(MenuRequest $request): \Illuminate\Http\JsonResponse
    {
        $id = $request->validated()['id'] ?? $request->route('id');
        $menuData = $this->menuService->getInfo((int)$id);
        return success('获取菜单详情成功', $menuData);
    }

    /**
     * 创建菜单
     */
    public function create(MenuRequest $request): \Illuminate\Http\JsonResponse
    {
        $menuData = $this->menuService->create($request->validated());
        return success('菜单创建成功', $menuData);
    }

    /**
     * 创建菜单 - DTO集成方式（推荐）
     */
    public function createWithDTO(MenuRequest $request): \Illuminate\Http\JsonResponse
    {
        // 获取验证后的DTO对象
        $menuDTO = $request->getValidatedDto();

        // 使用DTO创建菜单
        $resultDTO = $this->menuService->createFromDTO($menuDTO);

        return success('菜单创建成功', [
            'menu' => $resultDTO->toArray()
        ]);
    }

    /**
     * 更新菜单
     */
    public function update(MenuRequest $request): \Illuminate\Http\JsonResponse
    {
        $data = $request->validated();
        $id = $data['id'];
        $permissionIds = $data['permission_ids'] ?? [];

        $menuData = $this->menuService->update((int)$id, $data, $permissionIds);

        return success('菜单更新成功', $menuData);
    }

    /**
     * 更新菜单 - DTO集成方式（推荐）
     */
    public function updateWithDTO(MenuRequest $request): \Illuminate\Http\JsonResponse
    {
        // 获取验证后的DTO对象
        $menuDTO = $request->getValidatedDto();
        $permissionIds = $request->validated()['permission_ids'] ?? [];

        // 使用DTO更新菜单
        $resultDTO = $this->menuService->updateFromDTO($menuDTO, $permissionIds);

        return success('菜单更新成功', [
            'menu' => $resultDTO->toArray()
        ]);
    }

    /**
     * 批量删除菜单
     */
    public function batchDelete(MenuRequest $request): \Illuminate\Http\JsonResponse
    {
        $result = $this->menuService->batchDelete($request->validated());

        if ($result['failed'] > 0) {
            return success('批量删除完成，但有失败项', $result);
        }

        return success('批量删除成功', $result);
    }

    /**
     * 移除菜单权限关联
     */
    public function removePermission(MenuRequest $request)
    {
        $menuId = (int)$request->input('menu_id');
        $permissionId = (int)$request->input('permission_id');

        $result = $this->menuService->removePermission($menuId, $permissionId);

            return success('权限移除成功');
    }

    /**
     * 演示DTO字段转换的便利性
     */
    public function demonstrateDTOConversion(MenuRequest $request): \Illuminate\Http\JsonResponse
    {
        // 展示多种数据获取方式
        $methods = [
            '传统方式 - validated()' => $request->validated(),
            'DTO方式 - getValidatedDto()' => $request->getValidatedDto()->toArray(),
            '数据库格式 - getDatabaseData()' => $request->getDatabaseData(),
        ];

        return success('DTO转换演示', [
            'methods' => $methods,
            'benefits' => [
                '字段映射自动完成 - 前端menuCode自动转换为数据库menu_code',
                '类型安全 - IDE完整提示，不会出现字段名拼写错误',
                '单一数据源 - 只需在DTO中定义一次字段映射',
                '向后兼容 - 仍然支持传统的validated()方式'
            ]
        ]);
    }

    /**
     * 辅助方法：扁平化树形结构用于计算总数
     */
    private function flattenTree(array $tree): array
    {
        $result = [];

        foreach ($tree as $item) {
            $result[] = $item;
            if (!empty($item['children'])) {
                $result = array_merge($result, $this->flattenTree($item['children']));
            }
        }

        return $result;
    }
}
