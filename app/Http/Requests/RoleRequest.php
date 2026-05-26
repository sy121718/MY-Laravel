<?php
declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\BaseRequest;
use App\Service\Role\Dto\CreateRoleDto;
use App\Service\Role\Dto\UpdateRoleDto;

/**
 * 角色请求验证器
 * 字段定义来源 DTO：CreateRoleDto, UpdateRoleDto
 */
class RoleRequest extends BaseRequest
{
    /**
     * 确定用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 获取关联的 DTO 类名
     */
    protected function getDtoClass(): ?string
    {
        $method = $this->method();
        $uri = $this->route()->uri ?? '';

        return match(true) {
            str_contains($uri, 'create') && $method === 'POST' => CreateRoleDto::class,
            str_contains($uri, 'update') && $method === 'POST' => UpdateRoleDto::class,
            default => null,
        };
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        // 根据路由名称或请求参数判断场景
        $action = $this->input('action') ?? $this->getRouteAction();

        return match($action) {
            'list', 'index' => $this->getListRules(),
            'info', 'show' => $this->getInfoRules(),
            'create' => $this->getCreateRules(),
            'update' => $this->getUpdateRules(),
            'batchDelete' => $this->getBatchDeleteRules(),
            'removeMenu' => $this->getRemoveMenuRules(),
            'options' => $this->getOptionsRules(),
            'assignToAdmin' => $this->getAssignToAdminRules(),
            'removeFromAdmin' => $this->getRemoveFromAdminRules(),
            default => $this->getDefaultRules(),
        };
    }

    /**
     * 获取验证错误消息
     */
    public function messages(): array
    {
        return [
            // ID相关
            'id.required' => '角色ID不能为空',
            'id.integer' => '角色ID必须是整数',
            'id.min' => '角色ID必须大于0',

            // 角色基本信息
            'role_name.required' => '角色名称不能为空',
            'role_name.string' => '角色名称必须是字符串',
            'role_name.max' => '角色名称不能超过100个字符',

            'role_code.required' => '角色标识不能为空',
            'role_code.string' => '角色标识必须是字符串',
            'role_code.max' => '角色标识不能超过50个字符',
            'role_code.alpha_dash' => '角色标识只能包含字母、数字、下划线和破折号',
            'role_code.unique' => '角色标识已存在',

            'role_type.required' => '角色类型不能为空',
            'role_type.in' => '角色类型必须是：system,business',

            'data_scope.in' => '数据权限必须是：1,2,3,4,5',

            'sort_order.integer' => '排序必须是整数',
            'sort_order.min' => '排序必须大于等于0',

            'status.required' => '状态不能为空',
            'status.in' => '状态必须是0或1',

            'remark.string' => '备注必须是字符串',
            'remark.max' => '备注不能超过500个字符',

            // 菜单关联
            'menu_ids.array' => '菜单ID列表必须是数组',
            'menu_ids.*.integer' => '菜单ID必须是整数',
            'menu_ids.*.min' => '菜单ID必须大于0',

            'menu_id.required' => '菜单ID不能为空',
            'menu_id.integer' => '菜单ID必须是整数',
            'menu_id.min' => '菜单ID必须大于0',

            'role_id.required' => '角色ID不能为空',
            'role_id.integer' => '角色ID必须是整数',
            'role_id.min' => '角色ID必须大于0',

            // 批量操作
            'ids.required' => '请选择要操作的角色',
            'ids.array' => 'ID列表必须是数组',
            'ids.min' => '至少选择1个角色',
            'ids.max' => '最多选择100个角色',
            'ids.*.integer' => '角色ID必须是整数',
            'ids.*.min' => '角色ID必须大于0',

            // 管理员角色分配
            'admin_id.required' => '管理员ID不能为空',
            'admin_id.integer' => '管理员ID必须是整数',
            'admin_id.min' => '管理员ID必须大于0',
            'admin_id.exists' => '管理员不存在',

            'role_ids.required' => '请选择要分配的角色',
            'role_ids.array' => '角色ID列表必须是数组',
            'role_ids.min' => '至少选择1个角色',
            'role_ids.*.integer' => '角色ID必须是整数',
            'role_ids.*.min' => '角色ID必须大于0',

            // 查询参数
            'page.integer' => '页码必须是整数',
            'page.min' => '页码必须大于0',
            'limit.integer' => '每页数量必须是整数',
            'limit.min' => '每页数量必须大于0',
            'limit.max' => '每页数量不能超过100',

            'sort_field.string' => '排序字段必须是字符串',
            'sort_field.in' => '排序字段必须是：id,role_name,role_type,sort_order,status,create_time,update_time',
            'sort_order.in' => '排序方向必须是：asc,desc',
        ];
    }

    /**
     * 获取验证属性名称
     */
    public function attributes(): array
    {
        return [
            'id' => '角色ID',
            'role_name' => '角色名称',
            'role_code' => '角色标识',
            'role_type' => '角色类型',
            'data_scope' => '数据权限',
            'sort_order' => '排序',
            'status' => '状态',
            'remark' => '备注',
            'menu_ids' => '菜单列表',
            'menu_id' => '菜单ID',
            'role_id' => '角色ID',
            'ids' => '角色列表',
            'admin_id' => '管理员ID',
            'role_ids' => '角色列表',
            'page' => '页码',
            'limit' => '每页数量',
            'sort_field' => '排序字段',
        ];
    }

    /**
     * 准备验证数据 - 将路由参数合并到验证数据中
     */
    protected function prepareForValidationInternal(): void
    {
        // 如果路由中有ID参数，合并到验证数据中
        if ($this->route('id')) {
            $this->merge([
                'id' => $this->route('id'),
            ]);
        }
    }

    /**
     * 获取路由动作
     */
    private function getRouteAction(): string
    {
        $routeName = $this->route()->getName() ?? '';
        $method = $this->method();
        $uri = $this->path();

        // 根据路由特征判断动作
        if (str_contains($uri, 'getList') || str_contains($routeName, 'list')) {
            return 'list';
        }

        if (str_contains($uri, 'info') || str_contains($uri, 'show') || str_contains($routeName, 'show')) {
            return 'info';
        }

        if (str_contains($uri, 'batchDelete')) {
            return 'batchDelete';
        }

        if (str_contains($uri, 'removeMenu')) {
            return 'removeMenu';
        }

        if (str_contains($uri, 'getOptions') || str_contains($uri, 'options')) {
            return 'options';
        }

        if (str_contains($uri, 'assignToAdmin')) {
            return 'assignToAdmin';
        }

        if (str_contains($uri, 'removeFromAdmin')) {
            return 'removeFromAdmin';
        }

        if (str_contains($uri, 'create') && $method === 'POST') {
            return 'create';
        }

        if (str_contains($uri, 'update') && $method === 'POST') {
            return 'update';
        }

        // 默认根据HTTP方法判断
        return match($method) {
            'GET' => 'list',
            'POST' => 'create',
            'PUT', 'PATCH' => 'update',
            'DELETE' => 'delete',
            default => 'default',
        };
    }

    /**
     * 获取列表验证规则
     */
    private function getListRules(): array
    {
        return array_merge(
            $this->getPaginationRules(),
            $this->getSearchRules(),
            $this->getStatusRules(),
            [
                // 搜索条件
                'role_name' => 'nullable|string|max:100',
                'role_code' => 'nullable|string|max:50',
                'role_type' => 'nullable|in:system,business',
                'data_scope' => 'nullable|in:1,2,3,4,5',
                // 排序条件（只有这些字段可以排序）
                'id' => 'nullable|in:asc,desc',
                'sort_order' => 'nullable|in:asc,desc',
                'create_time' => 'nullable|in:asc,desc',
                'update_time' => 'nullable|in:asc,desc',
            ]
        );
    }

    /**
     * 获取详情验证规则
     */
    private function getInfoRules(): array
    {
        return [
            'id' => 'required|integer|min:1|exists:sys_role,id',
        ];
    }

    /**
     * 获取创建验证规则
     */
    private function getCreateRules(): array
    {
        return [
            'role_name' => 'required|string|max:100',
            'role_code' => 'required|string|max:50|alpha_dash|unique:sys_role,role_code',
            'role_type' => 'required|in:system,business',
            'data_scope' => 'nullable|in:1,2,3,4,5',
            'sort_order' => 'nullable|integer|min:0',
            'status' => 'required|in:0,1',
            'remark' => 'nullable|string|max:500',
            'menu_ids' => 'nullable|array',
            'menu_ids.*' => 'integer|min:1',
        ];
    }

    /**
     * 获取更新验证规则
     */
    private function getUpdateRules(): array
    {
        $id = $this->input('id');

        return [
            'id' => 'required|integer|min:1',
            'role_name' => 'nullable|string|max:100',
            'role_code' => 'nullable|string|max:50|alpha_dash|unique:sys_role,role_code,' . $id,
            'role_type' => 'nullable|in:system,business',
            'data_scope' => 'nullable|in:1,2,3,4,5',
            'sort_order' => 'nullable|integer|min:0',
            'status' => 'nullable|in:0,1',
            'remark' => 'nullable|string|max:500',
            'menu_ids' => 'nullable|array',
            'menu_ids.*' => 'integer|min:1',
        ];
    }

    /**
     * 获取批量删除验证规则
     */
    private function getBatchDeleteRules(): array
    {
        return [
            'ids' => 'required|array|min:1|max:100',
            'ids.*' => 'integer|min:1',
        ];
    }

    /**
     * 获取删除菜单关联验证规则
     */
    private function getRemoveMenuRules(): array
    {
        return [
            'role_id' => 'required|integer|min:1',
            'menu_id' => 'required|integer|min:1',
        ];
    }

    /**
     * 获取选项列表验证规则
     */
    private function getOptionsRules(): array
    {
        return [
            'role_type' => 'nullable|in:system,business',
            'status' => 'nullable|in:0,1',
        ];
    }

    /**
     * 获取分配角色给管理员验证规则
     */
    private function getAssignToAdminRules(): array
    {
        return [
            'admin_id' => 'required|integer|min:1|exists:sys_admin,id',
            'role_ids' => 'required|array|min:1',
            'role_ids.*' => 'integer|min:1|exists:sys_role,id',
        ];
    }

    /**
     * 获取移除管理员角色验证规则
     */
    private function getRemoveFromAdminRules(): array
    {
        return [
            'admin_id' => 'required|integer|min:1|exists:sys_admin,id',
            'role_id' => 'required|integer|min:1|exists:sys_role,id',
        ];
    }

    /**
     * 获取默认验证规则
     */
    private function getDefaultRules(): array
    {
        return $this->getPaginationRules();
    }
}
