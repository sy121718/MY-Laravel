<?php
declare(strict_types=1);

namespace App\Service\Admin\Profile;

use App\Models\Admin\SysAdminModel;

/**
 * 更新管理员个人信息
 *
 * 负责更新当前登录管理员的个人资料，包括：
 * - 基本信息（昵称、邮箱、手机号等）
 * - 唯一性验证（邮箱、手机号）
 *
 * @package App\Service\Admin\Profile
 */
class UpdateProfile
{
    public function __construct(
        protected SysAdminModel $adminModel
    ) {}

    /**
     * 更新当前管理员个人信息
     *
     * @param array $data 要更新的字段数据，可包含：
     *                    - name: 昵称
     *                    - email: 邮箱（需验证唯一性）
     *                    - phone: 手机号（需验证唯一性）
     *                    - avatar: 头像URL
     *                    - remark: 备注等
     * @return bool 更新成功返回 true
     */
    public function handle(array $data): bool
    {
        $admin = auth('admin')->user();
        !$admin && paramError('用户未登录');

        if (isset($data['email']) && $data['email'] !== $admin->email) {
            $this->adminModel->where('email', $data['email'])->where('id', '!=', $admin->id)->exists() && paramError('邮箱已被占用');
        }

        if (isset($data['phone']) && $data['phone'] !== $admin->phone) {
            $this->adminModel->where('phone', $data['phone'])->where('id', '!=', $admin->id)->exists() && paramError('手机号已被占用');
        }

        $admin->update($data);
        return true;
    }
}