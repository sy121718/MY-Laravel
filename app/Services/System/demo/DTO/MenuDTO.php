<?php
declare(strict_types=1);

namespace App\Services\System\demo\DTO;

use App\Models\System\SysMenusModel;

/**
 * 菜单数据传输对象
 */
class MenuDTO
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $menu_code,
        public readonly string $menu_name,
        public readonly string $type,
        public readonly ?int $parent_id,
        public readonly ?string $icon,
        public readonly ?string $route,
        public readonly ?string $component,
        public readonly ?string $redirect,
        public readonly int $sort_order,
        public readonly int $status,
        public readonly int $is_public,
        public readonly int $is_hidden,
        public readonly ?string $description,
        public readonly ?int $created_by,
        public readonly ?int $updated_by,
        public readonly ?string $created_at,
        public readonly ?string $updated_at,
        public readonly array $permissions = []
    ) {}

    /**
     * 从模型创建DTO
     */
    public static function fromModel(SysMenusModel $model): self
    {
        return new self(
            id: $model->id,
            menu_code: $model->menu_code,
            menu_name: $model->menu_name,
            type: $model->type,
            parent_id: $model->parent_id,
            icon: $model->icon,
            route: $model->route,
            component: $model->component,
            redirect: $model->redirect,
            sort_order: $model->sort_order,
            status: $model->status,
            is_public: $model->is_public,
            is_hidden: $model->is_hidden,
            description: $model->description,
            created_by: $model->created_by,
            updated_by: $model->updated_by,
            created_at: $model->created_at?->format('Y-m-d H:i:s'),
            updated_at: $model->updated_at?->format('Y-m-d H:i:s'),
            permissions: $model->permissions?->pluck('id')->toArray() ?? []
        );
    }

    /**
     * 从请求数据创建DTO
     */
    public static function fromRequest(array $requestData): self
    {
        return new self(
            id: $requestData['id'] ?? null,
            menu_code: $requestData['menuCode'] ?? $requestData['menu_code'] ?? '',
            menu_name: $requestData['menuName'] ?? $requestData['menu_name'] ?? '',
            type: $requestData['type'] ?? 'menu',
            parent_id: $requestData['parentId'] ?? $requestData['parent_id'] ?? 0,
            icon: $requestData['icon'] ?? null,
            route: $requestData['route'] ?? null,
            component: $requestData['component'] ?? null,
            redirect: $requestData['redirect'] ?? null,
            sort_order: $requestData['sortOrder'] ?? $requestData['sort_order'] ?? 0,
            status: $requestData['status'] ?? 1,
            is_public: $requestData['isPublic'] ?? $requestData['is_public'] ?? 0,
            is_hidden: $requestData['isHidden'] ?? $requestData['is_hidden'] ?? 0,
            description: $requestData['description'] ?? null,
            created_by: $requestData['createdBy'] ?? $requestData['created_by'] ?? null,
            updated_by: $requestData['updatedBy'] ?? $requestData['updated_by'] ?? null,
            created_at: $requestData['createdAt'] ?? now()->format('Y-m-d H:i:s'),
            updated_at: $requestData['updatedAt'] ?? now()->format('Y-m-d H:i:s'),
            permissions: $requestData['permissions'] ?? []
        );
    }

    /**
     * 转换为数据库数组（用于Repository操作）
     */
    public function toDatabaseArray(): array
    {
        return [
            'menu_code' => $this->menu_code,
            'menu_name' => $this->menu_name,
            'parent_id' => $this->parent_id,
            'type' => $this->type,
            'icon' => $this->icon,
            'route' => $this->route,
            'component' => $this->component,
            'redirect' => $this->redirect,
            'sort_order' => $this->sort_order,
            'status' => $this->status,
            'is_public' => $this->is_public,
            'is_hidden' => $this->is_hidden,
            'description' => $this->description,
        ];
    }

    /**
     * 转换为数组（用于前端响应）
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'menuCode' => $this->menu_code,      // 前端格式（驼峰）
            'menuName' => $this->menu_name,      // 前端格式（驼峰）
            'type' => $this->type,
            'parentId' => $this->parent_id,      // 前端格式（驼峰）
            'icon' => $this->icon,
            'route' => $this->route,
            'component' => $this->component,
            'redirect' => $this->redirect,
            'sortOrder' => $this->sort_order,    // 前端格式（驼峰）
            'status' => $this->status,
            'isPublic' => $this->is_public,     // 前端格式（驼峰）
            'isHidden' => $this->is_hidden,     // 前端格式（驼峰）
            'description' => $this->description,
            'createdBy' => $this->created_by,
            'updatedBy' => $this->updated_by,
            'createdAt' => $this->created_at,
            'updatedAt' => $this->updated_at,
            'permissions' => $this->permissions
        ];
    }

    /**
     * 转换为数组（兼容数据库格式）
     */
    public function toDatabaseFormatArray(): array
    {
        return [
            'id' => $this->id,
            'menu_code' => $this->menu_code,
            'menu_name' => $this->menu_name,
            'type' => $this->type,
            'parent_id' => $this->parent_id,
            'icon' => $this->icon,
            'route' => $this->route,
            'component' => $this->component,
            'redirect' => $this->redirect,
            'sort_order' => $this->sort_order,
            'status' => $this->status,
            'is_public' => $this->is_public,
            'is_hidden' => $this->is_hidden,
            'description' => $this->description,
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'permissions' => $this->permissions
        ];
    }
}