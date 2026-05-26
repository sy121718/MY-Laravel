<?php

declare(strict_types=1);

namespace App\Service\Admin\Auth;

use App\Models\Admin\SysAdminModel;
use App\Models\Admin\SysAdminRoleModel;
use App\Models\Admin\SysAdminSessionsModel;
use App\Service\Ops\Session\BatchKickout;
use App\Service\Ops\Session\CreateSession;
use Illuminate\Support\Facades\Hash;

/**
 * 管理员登录认证
 *
 * 负责处理管理员的登录验证，包括：
 * - 用户名密码验证
 * - 账号状态检查
 * - JWT Token 生成
 * - 登录会话创建
 * - 登录信息更新
 *
 * @package App\Service\Admin\Auth
 */
class Login
{
    public function __construct(
        protected SysAdminModel $adminModel,
        protected SysAdminSessionsModel $sessionsModel,
        protected SysAdminRoleModel $adminRoleModel,
        protected CreateSession $createSessionAction,
        protected BatchKickout $batchKickoutAction
    ) {}

    /**
     * 执行管理员登录
     *
     * @param array $data 登录数据，包含：
     *                    - username: 用户名
     *                    - password: 密码
     *                    - is_social_login: 是否社交登录（可选）
     * @return array 返回数据包含：
     *               - token: JWT 访问令牌
     *               - token_type: 令牌类型（bearer）
     *               - expires_in: 过期时间（秒）
     *               - admin_info: 管理员信息（不含密码）
     */
    public function handle(array $data)
    {
        $username = $data['username'] ?? '';
        $password = $data['password'] ?? '';

        empty($username) && paramError('用户名不能为空');
        empty($password) && paramError('密码不能为空');

        $admin = $this->adminModel->where('username', $username)->first();
        !$admin && paramError('账号或密码错误');
        $admin->status !== 1 && paramError('账号已被禁用');
        !Hash::check($password, $admin->password) && paramError('账号或密码错误');

        $authGuard = auth('admin');
        $token = $authGuard->login($admin);
        !$token && paramError('Token生成失败');

        $admin->last_login_time = now();
        $admin->last_login_ip = request()->ip();
        $admin->login_failure_count = 0;  // Reset failure count on successful login
        $admin->save();

        $this->createSessionAction->handle([
            'admin_id' => $admin->id,
            'token' => $token,
            'user_agent' => request()->header('User-Agent'),
            'ip' => request()->ip(),
        ]);

        $adminInfo = $admin->toArray();
        unset($adminInfo['password']);

        return [
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => (int) ($authGuard->factory()->getTTL() * 60),
            'admin_info' => $adminInfo,
        ];
    }
}
