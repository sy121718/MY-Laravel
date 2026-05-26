<?php
declare(strict_types=1);

namespace App\Http\Controllers\System;

use App\common\Utils\Tools\FileUpload;
use App\Http\Controllers\Controller;
use App\Http\Requests\AdminRequest;
use App\Models\Admin\SysAdminModel;
use App\Service\Admin\Auth as AuthAction;
use App\Service\Admin\Manage as ManageAction;
use App\Service\Admin\Permission as PermissionAction;
use App\Service\Admin\Profile as ProfileAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Mews\Captcha\Facades\Captcha;

/**
 * 管理员控制器 - PHP8+ 现代化版本
 */
class Manage extends Controller
{
    /**
     * 生成验证码
     */
    public function captcha(): JsonResponse
    {
        $result = Captcha::create('math', true);
        return $this->success($result, '验证码生成成功');
    }

    /**
     * 登录验证 (JWT)
     */
    public function login(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();

        // 验证验证码
        if (!$this->verifyCaptchaWithKey($data['captcha'], $data['key'] ?? '')) {
            paramError('验证码错误');
        }

        $result = app(AuthAction\Login::class)->handle($data);
        return $this->success($result, '登录成功');
    }

    /**
     * 手动验证验证码（解决跨域Session问题）
     */
    private function verifyCaptchaWithKey(string $input, string $key): bool
    {
        if (empty($key)) {
            return false;
        }

        try {
            $decrypted = decrypt($key);

            if (str_starts_with($decrypted, '$2y$')) {
                return Hash::check($input, $decrypted);
            }

            if (is_numeric($decrypted) && is_numeric($input)) {
                return (int)$input === (int)$decrypted;
            }

            return strtolower($input) === strtolower($decrypted);

        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * 退出登录
     */
    public function logout(): JsonResponse
    {
        app(AuthAction\Logout::class)->handle();
        return $this->success([], '退出登录成功');
    }

    /**
     * 创建管理员
     */
    public function create(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(ManageAction\Create::class)->handle($data);
        return $this->success($result, '创建管理员成功');
    }

    /**
     * 获取管理员详情 - RESTful风格
     */
    public function show(int $id): JsonResponse
    {
        $result = app(ManageAction\GetAdminFullInfo::class)->handle($id);
        return $this->success($result, '获取管理员详情成功');
    }

    /**
     * 更新管理员
     */
    public function update(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(ManageAction\Update::class)->handle($data);
        return $this->success($result, '更新管理员成功');
    }

    /**
     * 获取个人信息
     */
    public function getProfile(): JsonResponse
    {
        $result = app(ProfileAction\GetProfile::class)->handle();
        return $this->success($result, '获取个人信息成功');
    }

    /**
     * 修改个人信息
     */
    public function updateProfile(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(ProfileAction\UpdateProfile::class)->handle($data);
        return $this->success($result, '修改个人信息成功');
    }

    /**
     * 上传头像
     */
    public function uploadAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => 'required|file|image|max:5120',
        ], [
            'avatar.required' => '请选择要上传的头像',
            'avatar.file' => '上传的必须是文件',
            'avatar.image' => '只能上传图片文件',
            'avatar.max' => '头像大小不能超过5MB',
        ]);

        $file = $request->file('avatar');
        $result = FileUpload::uploadImage($file, 'avatar');

        $adminId = currentUser('id');
        $admin = SysAdminModel::find($adminId);

        if (!empty($admin['avatar'])) {
            $oldPath = str_replace('/storage/', '', parse_url($admin['avatar'], PHP_URL_PATH));
            FileUpload::deleteFile($oldPath, 'public_direct');
        }

        SysAdminModel::where('id', $adminId)->update([
            'avatar' => $result['url'],
        ]);

        return $this->success(['url' => $result['url']], '头像上传成功');
    }

    /**
     * 修改密码
     */
    public function changePassword(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        app(ProfileAction\ChangePassword::class)->handle($data);
        return $this->success([], '修改密码成功');
    }

    /**
     * 重置密码
     */
    public function resetPassword(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        app(AuthAction\ResetPassword::class)->handle($data);
        return $this->success([], '重置密码成功');
    }

    /**
     * 管理员列表（分页）
     */
    public function getList(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(ManageAction\GetList::class)->handle($data);
        return $this->success($result, '获取管理员列表成功');
    }

    /**
     * 管理员列表（RESTful 风格）
     */
    public function index(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(ManageAction\GetList::class)->handle($data);
        return $this->success($result, '获取管理员列表成功');
    }

    /**
     * 查看全部管理员
     */
    public function getAllAdmins(): JsonResponse
    {
        $result = app(ManageAction\GetAllAdmins::class)->handle();
        return $this->success($result, '获取全部管理员成功');
    }

    /**
     * 分配角色
     */
    public function assignAdminRoles(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(PermissionAction\AssignRoles::class)->handle($data);
        return $this->success($result, '分配角色成功');
    }

    /**
     * 移除角色
     */
    public function removeRole(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(PermissionAction\RevokeRole::class)->handle($data);
        return $this->success($result, '移除角色成功');
    }

    /**
     * 封禁管理员
     */
    public function banAdmin(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        app(ManageAction\BanAdmin::class)->handle($data);
        return $this->success([], '封禁管理员成功');
    }

    /**
     * 解封管理员
     */
    public function unbanAdmin(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        app(ManageAction\UnbanAdmin::class)->handle($data);
        return $this->success([], '解封管理员成功');
    }

    /**
     * 强制下线管理员
     */
    public function forceLogout(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        app(ManageAction\ForceLogout::class)->handle($data);
        return $this->success([], '强制下线成功');
    }

    /**
     * 踢用户下线
     */
    public function kickUser(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        app(ManageAction\KickUser::class)->handle($data['user_id']);
        return $this->success([], '踢用户下线成功');
    }

    /**
     * 重置登录失败次数
     */
    public function resetFailureCount(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        app(ManageAction\ResetFailureCount::class)->handle($data);
        return $this->success([], '重置失败次数成功');
    }

    /**
     * 获取菜单配置
     */
    public function ManageMenu(): JsonResponse
    {
        $result = app(ManageAction\GetMenu::class)->handle();
        return $this->success($result, '获取菜单配置成功');
    }

    /**
     * 获取管理员权限
     */
    public function getPermissions(int $staff_id): JsonResponse
    {
        $result = app(PermissionAction\GetPermissions::class)->handle($staff_id);
        return $this->success($result, '获取管理员权限成功');
    }

    /**
     * 获取管理员角色
     */
    public function getRoles(int $id): JsonResponse
    {
        $result = app(PermissionAction\GetRoles::class)->handle($id);
        return $this->success($result, '获取管理员角色成功');
    }

    /**
     * 获取管理员完整信息
     */
    public function getAdminFullInfo(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(ManageAction\GetAdminFullInfo::class)->handle($data['admin_id']);
        return $this->success($result, '获取管理员完整信息成功');
    }

    /**
     * 删除管理员
     */
    public function delete(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(ManageAction\Delete::class)->handle($data);
        return $this->success($result, '删除管理员成功');
    }
}
