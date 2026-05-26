<?php
declare(strict_types=1);

namespace App\Service\Admin\Profile;

use App\Models\Admin\SysAdminModel;
use App\Service\Admin\Profile\Dto\UpdateProfileDto;

/**
 * 获取管理员个人信息
 *
 * 获取当前登录管理员的个人资料，包括基本信息和角色信息
 *
 * @package App\Service\Admin\Profile
 */
class GetProfile
{
    public function __construct(
        protected SysAdminModel $adminModel
    ) {}

    /**
     * 获取当前管理员个人信息
     *
     * @return array 管理员信息数组，包含：
     *               - 基本字段（不含密码，前端字段格式）
     *               - roles: 角色列表
     *               - status, is_admin: 系统字段（只读）
     */
    public function handle(): array
    {
        $admin = auth('admin')->user();
        !$admin && paramError('用户未登录');

        $adminData = $admin->toArray();
        unset($adminData['password']);

        // 保存系统字段（只读）
        $systemFields = [
            'status' => $adminData['status'] ?? 1,
            'is_admin' => $adminData['is_admin'] ?? 0,
        ];

        // 转换为前端字段格式
        $adminData = UpdateProfileDto::dbToFront($adminData);

        // 恢复系统字段（只读，不可通过个人信息接口修改）
        $adminData['status'] = $systemFields['status'];
        $adminData['is_admin'] = $systemFields['is_admin'];

        // roles 保持原格式（后续可以考虑单独定义 RoleDto）
        $roles = $admin->roles()->get()->toArray();
        $adminData['roles'] = $roles;

        return $adminData;
    }
}