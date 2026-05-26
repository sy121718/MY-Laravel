<?php
declare(strict_types=1);

namespace App\Service\Role\Dto;

use App\common\Dto\BaseDto;

/**
 * 创建角色 DTO
 *
 * 用于创建角色时的数据传输
 * 自动处理 snake_case ↔ camelCase 字段转换
 */
class CreateRoleDto extends BaseDto
{
    /**
     * 前端字段名 => 数据库字段名 映射
     *
     * @var array<string, string>
     */
    protected static array $fields = [
        'id' => 'id',
        'role_code' => 'role_code',
        'role_name' => 'role_name',
        'role_type' => 'role_type',
        'data_scope' => 'data_scope',
        'sort_order' => 'sort_order',
        'status' => 'status',
        'remark' => 'remark',
        'menu_ids' => 'menu_ids',
    ];

    /**
     * @param string $roleCode 角色编码
     * @param string $roleName 角色名称
     * @param string $roleType 角色类型：1=岗位角色，2=功能角色，3=管理角色
     * @param int|null $dataScope 数据权限范围：1=全部，2=本部门，3=本部门及下级，4=仅本人
     * @param int|null $sortOrder 排序号
     * @param int $status 状态：1=启用，0=禁用
     * @param string|null $remark 备注
     * @param array<int> $menuIds 菜单ID数组
     */
    public function __construct(
        public readonly string $roleCode,
        public readonly string $roleName,
        public readonly string $roleType = '1',
        public readonly ?int $dataScope = null,
        public readonly ?int $sortOrder = null,
        public readonly int $status = 1,
        public readonly ?string $remark = null,
        public readonly array $menuIds = []
    ) {}
}
