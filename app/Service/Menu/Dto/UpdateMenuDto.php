<?php
declare(strict_types=1);

namespace App\Service\Menu\Dto;

use App\common\Dto\BaseDto;

/**
 * 更新菜单 DTO
 *
 * 用于更新菜单时的数据传输
 * 自动处理 snake_case ↔ camelCase 字段转换
 */
class UpdateMenuDto extends BaseDto
{
    /**
     * 前端字段名 => 数据库字段名 映射
     *
     * @var array<string, string>
     */
    protected static array $fields = [
        'id' => 'id',
        'menu_code' => 'menu_code',
        'menu_name' => 'menu_name',
        'parent_id' => 'parent_id',
        'type' => 'type',
        'title' => 'title',
        'path' => 'path',
        'component' => 'component',
        'external_url' => 'external_url',
        'icon' => 'icon',
        'status' => 'status',
        'is_hidden' => 'is_hidden',
        'is_public' => 'is_public',
        'sort_order' => 'sort_order',
        'permission_ids' => 'permission_ids',
    ];

    /**
     * @param int $id 菜单ID
     * @param string|null $menuCode 菜单标识码
     * @param string|null $menuName 菜单名称
     * @param int|null $parentId 上级菜单ID
     * @param int|null $type 类型：1=目录，2=菜单，3=外链，4=iframe，5=按钮
     * @param string|null $title 显示标题
     * @param string|null $path 路由地址
     * @param string|null $component 页面组件路径
     * @param string|null $externalUrl 外部链接地址
     * @param string|null $icon 菜单图标
     * @param int|null $status 状态：1=启用，0=禁用
     * @param int|null $isHidden 是否隐藏：0=显示，1=隐藏
     * @param int|null $isPublic 是否公共菜单：0=否，1=是
     * @param int|null $sortOrder 排序号
     * @param array<int> $permissionIds 权限ID数组
     */
    public function __construct(
        public readonly int $id,
        public readonly ?string $menuCode = null,
        public readonly ?string $menuName = null,
        public readonly ?int $parentId = null,
        public readonly ?int $type = null,
        public readonly ?string $title = null,
        public readonly ?string $path = null,
        public readonly ?string $component = null,
        public readonly ?string $externalUrl = null,
        public readonly ?string $icon = null,
        public readonly ?int $status = null,
        public readonly ?int $isHidden = null,
        public readonly ?int $isPublic = null,
        public readonly ?int $sortOrder = null,
        public readonly array $permissionIds = []
    ) {}
}
