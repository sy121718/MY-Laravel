<?php
declare(strict_types=1);

namespace App\Service\Role\Dto;

use App\common\Dto\BaseDto;

/**
 * 更新角色 DTO
 *
 * 用于更新角色时的数据传输
 * 自动处理 snake_case ↔ camelCase 字段转换
 */
class UpdateRoleDto extends BaseDto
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
     * @param int $id 角色ID
     * @param string|null $roleCode 角色编码
     * @param string|null $roleName 角色名称
     * @param string|null $roleType 角色类型：1=岗位角色，2=功能角色，3=管理角色
     * @param int|null $dataScope 数据权限范围：1=全部，2=本部门，3=本部门及下级，4=仅本人
     * @param int|null $sortOrder 排序号
     * @param int|null $status 状态：1=启用，0=禁用
     * @param string|null $remark 备注
     * @param array<int> $menuIds 菜单ID数组
     */
    public function __construct(
        public readonly int $id,
        public readonly ?string $roleCode = null,
        public readonly ?string $roleName = null,
        public readonly ?string $roleType = null,
        public readonly ?int $dataScope = null,
        public readonly ?int $sortOrder = null,
        public readonly ?int $status = null,
        public readonly ?string $remark = null,
        public readonly array $menuIds = []
    ) {}
}
