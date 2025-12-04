<?php
declare(strict_types=1);

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Services\System\AdminService;
use App\Services\Auth\JwtAuthService;
use App\Http\Requests\AdminRequest;
use App\Models\System\SysAdminModel;
use App\Utils\Tools\FileUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Mews\Captcha\Facades\Captcha;
use Illuminate\Http\Request;

/**
 * 管理员控制器 - PHP8+ 现代化版本
 */
class Manage extends Controller
{
    public function __construct(
        protected AdminService $adminService,
        protected JwtAuthService $jwtAuthService,
    ) {}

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



        // 尝试验证验证码并记录结果
        // 由于跨域问题，手动验证传递的key
        try {
            $captchaResult = $this->verifyCaptchaWithKey($data['captcha'], $data['key'] ?? '');
        } catch (\Exception $e) {
            $captchaResult = false;
        }



        if (!$captchaResult) {

            paramError('验证码错误');
        }

        $result = $this->adminService->login($data);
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
            // 解密key获取原始验证码数据
            $decrypted = decrypt($key);

            // 如果解密结果是哈希值（以$2y$开头），使用密码验证
            if (str_starts_with($decrypted, '$2y$')) {
                return Hash::check($input, $decrypted);
            }

            // 验证算术题答案（数字比较）
            if (is_numeric($decrypted) && is_numeric($input)) {
                return (int)$input === (int)$decrypted;
            }

            // 字符串比较（不区分大小写）
            return strtolower($input) === strtolower($decrypted);

        } catch (\Exception $e) {

            return false;
        }
    }

    /**
     * 退出登录
     * 操作：1. JWT Token加入黑名单  2. 会话记录软删除（status=0）
     */
    public function logout(AdminRequest $request): JsonResponse
    {
        $this->adminService->logout();
        return $this->success([], '退出登录成功');
    }

    /**
     * 创建管理员
     */
    public function create(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->adminService->create($data);
        return $this->success($result, '创建管理员成功');
    }

    /**
     * 获取管理员详情 - RESTful风格
     */
    public function show(AdminRequest $request, int $id): JsonResponse
    {
        $result = $this->adminService->getAdminFullInfo($id);
        return $this->success($result, '获取管理员详情成功');
    }

    /**
     * 更新管理员（POST请求，ID在请求体中）
     */
    public function update(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->adminService->update($data);
        return $this->success($result, '更新管理员成功');
    }

    /**
     * 获取个人信息
     */
    public function getProfile(AdminRequest $request): JsonResponse
    {
        $result = $this->adminService->getProfile();
        return $this->success($result, '获取个人信息成功');
    }

    /**
     * 修改个人信息
     */
    public function updateProfile(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->adminService->updateProfile($data);
        return $this->success($result, '修改个人信息成功');
    }

    /**
     * 上传头像
     */
    public function uploadAvatar(Request $request): JsonResponse
    {
        // 验证上传文件
        $request->validate([
            'avatar' => 'required|file|image|max:5120', // 最大5MB
        ], [
            'avatar.required' => '请选择要上传的头像',
            'avatar.file' => '上传的必须是文件',
            'avatar.image' => '只能上传图片文件',
            'avatar.max' => '头像大小不能超过5MB',
        ]);

        // 获取上传的文件
        $file = $request->file('avatar');
        // 上传头像（失败会自动抛出异常）
        $result = FileUpload::uploadImage($file, 'avatar');
        // 获取当前登录管理员ID
        $adminId = currentUser('id');
        // 删除旧头像（如果存在）
        $admin = SysAdminModel::find($adminId);
        if (!empty($admin['avatar'])) {
            // 从URL中提取路径
            $oldPath = str_replace('/storage/', '', parse_url($admin['avatar'], PHP_URL_PATH));
            FileUpload::deleteFile($oldPath, 'public_direct');
        }
        // 直接更新管理员头像字段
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
        $result = $this->adminService->changePassword($data);
        return $this->success($result, '修改密码成功');
    }

    /**
     * 重置密码
     */
    public function resetPassword(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->adminService->resetPassword($data);
        return $this->success($result, '重置密码成功');
    }

    /**
     * 管理员列表（分页）
     */
    public function getList(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->adminService->getList($data);
        return $this->success($result, '获取管理员列表成功');
    }

    /**
     * 查看全部管理员
     */
    public function getAllAdmins(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->adminService->getAllAdmins();
        return $this->success($result, '获取全部管理员成功');
    }

    /**
     * 分配角色
     */
    public function assignAdminRoles(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->adminService->assignAdminRoles($data);
        return $this->success($result, '分配角色成功');
    }

    /**
     * 封禁管理员
     */
    public function banAdmin(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->adminService->banAdmin($data);
        return $this->success($result, '封禁管理员成功');
    }

    /**
     * 解封管理员
     */
    public function unbanAdmin(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->adminService->unbanAdmin($data);
        return $this->success($result, '解封管理员成功');
    }

    /**
     * 强制下线管理员
     */
    public function forceLogout(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->adminService->forceLogout($data);
        return $this->success($result, '强制下线成功');
    }

    /**
     * 重置登录失败次数
     */
    public function resetFailureCount(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->adminService->resetFailureCount($data);
        return $this->success($result, '重置失败次数成功');
    }


    public function ManageMenu(): JsonResponse
    {
        $result = $this->adminService->menu();
        return $this->success($result, '获取菜单配置成功');

    }

    /**
     * 分配部门
     */
    public function assignDepartment(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->adminService->assignDepartment($data);
        return $this->success($result, '分配部门成功');
    }

    /**
     * 分配岗位
     */
    public function assignPositions(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->adminService->assignPositions($data);
        return $this->success($result, '分配岗位成功');
    }

    /**
     * 移除岗位
     */
    public function removePosition(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->adminService->removePosition($data);
        return $this->success($result, '移除岗位成功');
    }

    /**
     * 移除角色
     */
    public function removeRole(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->adminService->removeRole($data);
        return $this->success($result, '移除角色成功');
    }

    /**
     * 移除部门关联
     */
    public function removeDepartment(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->adminService->removeDepartment($data);
        return $this->success($result, '移除部门关联成功');
    }

    /**
     * 获取管理员完整信息
     */
    public function getAdminFullInfo(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->adminService->getAdminFullInfo($data['admin_id']);
        return $this->success($result, '获取管理员完整信息成功');
    }

    /**
     * 踢用户下线
     */
    public function kickUser(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->adminService->kickUser($data['user_id']);
        return $this->success($result, '踢用户下线成功');
    }

    /**
     * 管理员列表
     */
    public function index(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->adminService->getList($data);
        return $this->success($result, '获取管理员列表成功');
    }

    /**
     * 删除管理员
     */
    public function delete(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->adminService->delete($data);
        return $this->success($result, '删除管理员成功');
    }



    public function emailConfig(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->adminService->emailConfig($data);
        return $this->success($result, '邮箱配置成功');
    }

    /**
     * 编辑邮箱配置
     */
    public function emailEdit(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->adminService->emailEdit($data);
        return $this->success($result, '编辑邮箱配置成功');
    }

    /**
     * 删除邮箱配置
     */
    public function emailDelete(AdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->adminService->emailDelete($data);
        return $this->success($result, '删除邮箱配置成功');
    }


}
