<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 管理员验证器
 * 根据不同的路由和请求方法动态调整验证规则
 */
class AdminRequest extends FormRequest
{
    /**
     * 确定用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        return true; // 权限验证由中间件处理
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        $method = $this->method();
        $routeName = $this->route()->getName() ?? '';
        $uri = $this->route()->uri ?? '';

        // 根据路由URI和请求方法判断场景
        if (str_contains($uri, 'login')) {
            return $this->getLoginRules();
        }

        if (str_contains($uri, 'captcha')) {
            return []; // 验证码生成不需要验证
        }

        if (str_contains($uri, 'logout')) {
            return []; // 退出登录不需要验证
        }

        if (str_contains($uri, 'profile')) {
            if ($method === 'GET') {
                return []; // 获取个人信息不需要验证
            }
            return $this->getUpdateProfileRules();
        }

        if (str_contains($uri, 'changePassword')) {
            return $this->getChangePasswordRules();
        }

        if (str_contains($uri, 'resetPassword')) {
            return $this->getResetPasswordRules();
        }

        if (str_contains($uri, 'create') && $method === 'POST') {
            return $this->getCreateRules();
        }

        if (str_contains($uri, 'update') && $method === 'POST') {
            return $this->getUpdateRules();
        }

        if (str_contains($uri, 'show') || preg_match('/\/\d+$/', $uri)) {
            return $this->getShowRules();
        }

        if (str_contains($uri, 'list')) {
            return $this->getListRules();
        }

        // 管理员列表页面 - 匹配 /api/System/manage 根路径
        if (preg_match('/api\/System\/manage\/?$/', $uri) && $method === 'GET') {
            return $this->getListRules();
        }

        if (str_contains($uri, 'getAllAdmins')) {
            return []; // 获取全部管理员不需要验证
        }

        if (str_contains($uri, 'assignRoles')) {
            return $this->getAssignRolesRules();
        }

        if (str_contains($uri, 'banAdmin')) {
            return $this->getBanAdminRules();
        }

        if (str_contains($uri, 'unbanAdmin')) {
            return $this->getUnbanAdminRules();
        }

        if (str_contains($uri, 'forceLogout')) {
            return $this->getForceLogoutRules();
        }

        if (str_contains($uri, 'resetFailureCount')) {
            return $this->getResetFailureCountRules();
        }

        if (str_contains($uri, 'assignDepartment')) {
            return $this->getAssignDepartmentRules();
        }

        if (str_contains($uri, 'assignPositions')) {
            return $this->getAssignPositionsRules();
        }

        if (str_contains($uri, 'removePosition')) {
            return $this->getRemovePositionRules();
        }

        if (str_contains($uri, 'removeRole')) {
            return $this->getRemoveRoleRules();
        }

        if (str_contains($uri, 'removeDepartment')) {
            return $this->getRemoveDepartmentRules();
        }

        if (str_contains($uri, 'getAdminFullInfo')) {
            return $this->getAdminFullInfoRules();
        }

        if (str_contains($uri, 'kickUser')) {
            return $this->getKickUserRules();
        }

        if (str_contains($uri, 'delete') && $method === 'POST') {
            return $this->getDeleteRules();
        }

        return [];
    }

    /**
     * 登录验证规则
     */
    private function getLoginRules(): array
    {
        return [
            'username' => 'required|string|max:50',
            'password' => 'required|string|min:6|max:100',
            'captcha' => 'required|string', // 只验证必填，不验证captcha规则
            'key' => 'required|string', // 验证码key，必填
            'is_social_login' => 'nullable|boolean',
        ];
    }

    /**
     * 创建管理员验证规则
     */
    private function getCreateRules(): array
    {
        return [
            'username' => 'required|string|max:50|unique:sys_admin,username',
            'password' => 'required|string|min:6|max:100',
            'nickname' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100|unique:sys_admin,email',
            'phone' => 'nullable|string|max:20|regex:/^1[3-9]\d{9}$/',
            'avatar' => 'nullable|string|max:255',
            'dept_id' => 'nullable|integer|min:1',
            'status' => 'nullable|in:0,1,2,3',
            'is_admin' => 'nullable|in:0,1',
            'remark' => 'nullable|string|max:500',
        ];
    }

    /**
     * 更新管理员验证规则
     */
    private function getUpdateRules(): array
    {
        $adminId = $this->input('id');
        
        return [
            'id' => 'required|integer|min:1',
            'username' => 'required|string|max:50|unique:sys_admin,username,' . $adminId,
            'nickname' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100|unique:sys_admin,email,' . $adminId,
            'phone' => 'nullable|string|max:20|regex:/^1[3-9]\d{9}$/',
            'avatar' => 'nullable|string|max:255',
            'dept_id' => 'nullable|integer|min:1',
            'status' => 'nullable|in:0,1,2,3',
            'is_admin' => 'nullable|in:0,1',
            'remark' => 'nullable|string|max:500',
        ];
    }

    /**
     * 查看详情验证规则
     */
    private function getShowRules(): array
    {
        return [
            'id' => 'sometimes|integer|min:1', // 路由参数，可选验证
        ];
    }

    /**
     * 列表查询验证规则
     */
    private function getListRules(): array
    {
        return [
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
            // 搜索条件（只能用于筛选，不能排序）
            'username' => 'nullable|string|max:50',
            'nickname' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100',
            'phone' => 'nullable|string|max:20',
            'status' => 'nullable|in:0,1,2,3',
            'dept_id' => 'nullable|integer|min:1',
            // 排序条件（只有这些字段可以排序）
            'id' => 'nullable|in:asc,desc',
            'last_login_time' => 'nullable|in:asc,desc',
            'create_time' => 'nullable|in:asc,desc',
            'update_time' => 'nullable|in:asc,desc',
        ];
    }

    /**
     * 修改个人信息验证规则
     */
    private function getUpdateProfileRules(): array
    {
        return [
            'nickname' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100',
            'phone' => 'nullable|string|max:20|regex:/^1[3-9]\d{9}$/',
            'avatar' => 'nullable|string|max:255',
        ];
    }

    /**
     * 修改密码验证规则
     */
    private function getChangePasswordRules(): array
    {
        return [
            'old_password' => 'required|string|min:6|max:100',
            'new_password' => 'required|string|min:6|max:100|same:confirm_password',
            'confirm_password' => 'required|string|min:6|max:100',
        ];
    }

    /**
     * 重置密码验证规则
     */
    private function getResetPasswordRules(): array
    {
        return [
            'admin_id' => 'required|integer|min:1',
            'new_password' => 'required|string|min:6|max:100',
        ];
    }

    /**
     * 分配角色验证规则
     */
    private function getAssignRolesRules(): array
    {
        return [
            'admin_id' => 'required|integer|min:1',
            'role_ids' => 'required|array|min:1',
            'role_ids.*' => 'integer|min:1',
        ];
    }

    /**
     * 封禁管理员验证规则
     */
    private function getBanAdminRules(): array
    {
        return [
            'admin_id' => 'required|integer|min:1',
            'reason' => 'nullable|string|max:500',
        ];
    }

    /**
     * 解封管理员验证规则
     */
    private function getUnbanAdminRules(): array
    {
        return [
            'admin_id' => 'required|integer|min:1',
        ];
    }

    /**
     * 强制下线验证规则
     */
    private function getForceLogoutRules(): array
    {
        return [
            'admin_id' => 'required|integer|min:1',
        ];
    }

    /**
     * 重置失败次数验证规则
     */
    private function getResetFailureCountRules(): array
    {
        return [
            'admin_id' => 'required|integer|min:1',
        ];
    }

    /**
     * 分配部门验证规则
     */
    private function getAssignDepartmentRules(): array
    {
        return [
            'admin_id' => 'required|integer|min:1',
            'dept_id' => 'required|integer|min:1',
        ];
    }

    /**
     * 分配岗位验证规则
     */
    private function getAssignPositionsRules(): array
    {
        return [
            'admin_id' => 'required|integer|min:1',
            'position_ids' => 'required|array|min:1',
            'position_ids.*' => 'integer|min:1',
            'main_position_id' => 'nullable|integer|min:1',
        ];
    }

    /**
     * 移除岗位验证规则
     */
    private function getRemovePositionRules(): array
    {
        return [
            'admin_id' => 'required|integer|min:1',
            'position_id' => 'required|integer|min:1',
        ];
    }

    /**
     * 移除角色验证规则
     */
    private function getRemoveRoleRules(): array
    {
        return [
            'admin_id' => 'required|integer|min:1',
            'role_id' => 'required|integer|min:1',
        ];
    }

    /**
     * 移除部门关联验证规则
     */
    private function getRemoveDepartmentRules(): array
    {
        return [
            'admin_id' => 'required|integer|min:1',
        ];
    }

    /**
     * 获取管理员完整信息验证规则
     */
    private function getAdminFullInfoRules(): array
    {
        return [
            'admin_id' => 'required|integer|min:1',
        ];
    }

    /**
     * 踢用户下线验证规则
     */
    private function getKickUserRules(): array
    {
        return [
            'user_id' => 'required|integer|min:1',
        ];
    }

    /**
     * 删除管理员验证规则
     */
    private function getDeleteRules(): array
    {
        return [
            'id' => 'required|integer|min:1',
        ];
    }

    /**
     * 获取验证错误消息
     */
    public function messages(): array
    {
        return [
            'username.required' => '用户名不能为空',
            'username.string' => '用户名必须是字符串',
            'username.max' => '用户名不能超过50个字符',
            'username.unique' => '用户名已存在',
            
            'password.required' => '密码不能为空',
            'password.string' => '密码必须是字符串',
            'password.min' => '密码不能少于6个字符',
            'password.max' => '密码不能超过100个字符',
            'password.confirmed' => '两次密码输入不一致',
            
            'old_password.required' => '旧密码不能为空',
            'new_password.required' => '新密码不能为空',
            'new_password.same' => '两次密码输入不一致',
            'confirm_password.required' => '确认密码不能为空',
            
            'captcha.required' => '验证码不能为空',
            'captcha.captcha' => '验证码错误',
            'key.required' => '验证码key不能为空',
            'key.string' => '验证码key必须是字符串',
            
            'nickname.string' => '昵称必须是字符串',
            'nickname.max' => '昵称不能超过50个字符',
            
            'email.email' => '邮箱格式不正确',
            'email.max' => '邮箱不能超过100个字符',
            'email.unique' => '邮箱已存在',
            
            'phone.string' => '手机号必须是字符串',
            'phone.max' => '手机号不能超过20个字符',
            'phone.regex' => '手机号格式不正确',
            
            'avatar.string' => '头像必须是字符串',
            'avatar.max' => '头像地址不能超过255个字符',
            
            'dept_id.integer' => '部门ID必须是整数',
            'dept_id.min' => '部门ID必须大于0',
            
            'status.in' => '状态值必须是0、1、2或3',
            'is_admin.in' => '管理员标识必须是0或1',
            
            'remark.string' => '备注必须是字符串',
            'remark.max' => '备注不能超过500个字符',
            
            'id.required' => 'ID不能为空',
            'id.integer' => 'ID必须是整数',
            'id.min' => 'ID必须大于0',
            
            'admin_id.required' => '管理员ID不能为空',
            'admin_id.integer' => '管理员ID必须是整数',
            'admin_id.min' => '管理员ID必须大于0',
            
            'user_id.required' => '用户ID不能为空',
            'user_id.integer' => '用户ID必须是整数',
            'user_id.min' => '用户ID必须大于0',
            
            'role_ids.required' => '角色ID列表不能为空',
            'role_ids.array' => '角色ID列表必须是数组',
            'role_ids.min' => '至少选择一个角色',
            'role_ids.*.integer' => '角色ID必须是整数',
            'role_ids.*.min' => '角色ID必须大于0',
            
            'position_ids.required' => '岗位ID列表不能为空',
            'position_ids.array' => '岗位ID列表必须是数组',
            'position_ids.min' => '至少选择一个岗位',
            'position_ids.*.integer' => '岗位ID必须是整数',
            'position_ids.*.min' => '岗位ID必须大于0',
            
            'role_id.required' => '角色ID不能为空',
            'role_id.integer' => '角色ID必须是整数',
            'role_id.min' => '角色ID必须大于0',
            
            'position_id.required' => '岗位ID不能为空',
            'position_id.integer' => '岗位ID必须是整数',
            'position_id.min' => '岗位ID必须大于0',
            
            'main_position_id.integer' => '主岗位ID必须是整数',
            'main_position_id.min' => '主岗位ID必须大于0',
            
            'page.integer' => '页码必须是整数',
            'page.min' => '页码必须大于0',
            
            'limit.integer' => '每页数量必须是整数',
            'limit.min' => '每页数量必须大于0',
            'limit.max' => '每页数量不能超过100',
            
            'sort_field.string' => '排序字段必须是字符串',
            'sort_field.in' => '排序字段必须是有效的字段名',
            
            'sort_order.in' => '排序方向必须是asc或desc',
            
            'reason.string' => '原因必须是字符串',
            'reason.max' => '原因不能超过500个字符',
        ];
    }

    /**
     * 获取验证属性名称
     */
    public function attributes(): array
    {
        return [
            'username' => '用户名',
            'password' => '密码',
            'old_password' => '旧密码',
            'new_password' => '新密码',
            'confirm_password' => '确认密码',
            'captcha' => '验证码',
            'nickname' => '昵称',
            'email' => '邮箱',
            'phone' => '手机号',
            'avatar' => '头像',
            'dept_id' => '部门ID',
            'status' => '状态',
            'is_admin' => '管理员标识',
            'remark' => '备注',
            'id' => 'ID',
            'admin_id' => '管理员ID',
            'user_id' => '用户ID',
            'role_ids' => '角色列表',
            'position_ids' => '岗位列表',
            'role_id' => '角色ID',
            'position_id' => '岗位ID',
            'main_position_id' => '主岗位ID',
            'page' => '页码',
            'limit' => '每页数量',
            'sort_field' => '排序字段',
            'sort_order' => '排序方向',
            'reason' => '原因',
        ];
    }

    /**
     * 准备验证数据 - 将路由参数合并到验证数据中
     */
    protected function prepareForValidation()
    {
        // 如果路由中有id参数，合并到验证数据中
        if ($this->route('id')) {
            $this->merge([
                'id' => $this->route('id'),
            ]);
        }
        
        // 如果路由中有admin_id参数，合并到验证数据中
        if ($this->route('admin_id')) {
            $this->merge([
                'admin_id' => $this->route('admin_id'),
            ]);
        }
    }
}