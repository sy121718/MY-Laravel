<?php
declare(strict_types=1);

namespace App\Service\Admin\Profile;

use App\Models\Admin\SysAdminModel;
use Illuminate\Support\Facades\Hash;

/**
 * 修改管理员个人密码
 *
 * 负责当前登录管理员修改自己的密码
 * 需要验证旧密码的正确性
 *
 * @package App\Service\Admin\Profile
 */
class ChangePassword
{
    public function __construct(
        protected SysAdminModel $adminModel
    ) {}

    /**
     * 修改当前管理员密码
     *
     * @param string $oldPassword 旧密码
     * @param string $newPassword 新密码
     * @return bool 修改成功返回 true
     */
    public function handle(string $oldPassword, string $newPassword): bool
    {
        $admin = auth('admin')->user();
        !$admin && paramError('用户未登录');

        !Hash::check($oldPassword, $admin->password) && paramError('旧密码错误');

        $admin->password = Hash::make($newPassword);
        $admin->save();

        return true;
    }
}