<?php
declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\BaseRequest;
use App\Service\Permission\Dto\PermissionItemDto;
use App\Service\Permission\Dto\BatchCreatePermissionDto;
use App\Service\Permission\Dto\BatchUpdatePermissionDto;

/**
 * 权限请求验证器
 * 字段定义来源 DTO：PermissionItemDto, BatchCreatePermissionDto, BatchUpdatePermissionDto
 */
class PermissionRequest extends BaseRequest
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
            str_contains($uri, 'batchCreate') && $method === 'POST' => BatchCreatePermissionDto::class,
            str_contains($uri, 'batchUpdate') && $method === 'POST' => BatchUpdatePermissionDto::class,
            str_contains($uri, 'create') && $method === 'POST' => PermissionItemDto::class,
            str_contains($uri, 'update') && $method === 'POST' => PermissionItemDto::class,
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
            'treeList', 'list', 'index' => $this->getTreeListRules(),
            'info', 'show' => $this->getInfoRules(),
            'create' => $this->getCreateRules(),
            'update' => $this->getUpdateRules(),
            'batchCreate' => $this->getBatchCreateRules(),
            'batchUpdate' => $this->getBatchUpdateRules(),
            'batchDelete' => $this->getBatchDeleteRules(),
            'options' => $this->getOptionsRules(),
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
            'id.required' => '权限ID不能为空',
            'id.integer' => '权限ID必须是整数',
            'id.min' => '权限ID必须大于0',
            'id.exists' => '权限不存在',

            // 权限基本信息
            'perm_name.required' => '权限名称不能为空',
            'perm_name.string' => '权限名称必须是字符串',
            'perm_name.max' => '权限名称不能超过100个字符',

            'perm_code.required' => '权限标识不能为空',
            'perm_code.string' => '权限标识必须是字符串',
            'perm_code.max' => '权限标识不能超过100个字符',
            'perm_code.alpha_dash' => '权限标识只能包含字母、数字、下划线、破折号和冒号',
            'perm_code.unique' => '权限标识已存在',

            'parent_id.integer' => '父级权限ID必须是整数',
            'parent_id.min' => '父级权限ID必须大于等于0',
            'parent_id.exists' => '父级权限不存在',

            'api_path.required' => 'API路径不能为空',
            'api_path.string' => 'API路径必须是字符串',
            'api_path.max' => 'API路径不能超过200个字符',

            'http_method.required' => 'HTTP方法不能为空',
            'http_method.in' => 'HTTP方法必须是：GET,POST,PUT,PATCH,DELETE,OPTIONS,HEAD',

            'controller_method.required' => '控制器方法不能为空',
            'controller_method.string' => '控制器方法必须是字符串',
            'controller_method.max' => '控制器方法不能超过100个字符',

            'is_public.in' => '是否公开必须是0或1',

            'rate_limit.integer' => '限流次数必须是整数',
            'rate_limit.min' => '限流次数必须大于等于0',

            'route_priority.integer' => '路由优先级必须是整数',
            'route_priority.min' => '路由优先级必须大于等于0',

            'status.required' => '状态不能为空',
            'status.in' => '状态必须是0或1',

            'remark.string' => '备注必须是字符串',
            'remark.max' => '备注不能超过500个字符',

            // 批量操作
            'data.required' => '权限数据不能为空',
            'data.array' => '权限数据必须是数组',
            'data.min' => '至少提供1个权限数据',
            'data.max' => '最多提供100个权限数据',

            'data.*.perm_name.required' => '权限名称不能为空',
            'data.*.perm_code.required' => '权限标识不能为空',
            'data.*.api_path.required' => 'API路径不能为空',
            'data.*.http_method.required' => 'HTTP方法不能为空',
            'data.*.controller_method.required' => '控制器方法不能为空',

            'ids.required' => '请选择要操作的权限',
            'ids.array' => 'ID列表必须是数组',
            'ids.min' => '至少选择1个权限',
            'ids.max' => '最多选择100个权限',
            'ids.*.integer' => '权限ID必须是整数',
            'ids.*.min' => '权限ID必须大于0',

            // 查询参数
            'page.integer' => '页码必须是整数',
            'page.min' => '页码必须大于0',
            'limit.integer' => '每页数量必须是整数',
            'limit.min' => '每页数量必须大于0',
            'limit.max' => '每页数量不能超过100',

            'sort_field.string' => '排序字段必须是字符串',
            'sort_field.in' => '排序字段必须是：id,perm_name,perm_code,parent_id,route_priority,status,create_time,update_time',
            'sort_order.in' => '排序方向必须是：asc,desc',
        ];
    }

    /**
     * 获取验证属性名称
     */
    public function attributes(): array
    {
        return [
            'id' => '权限ID',
            'perm_name' => '权限名称',
            'perm_code' => '权限标识',
            'parent_id' => '父级权限',
            'api_path' => 'API路径',
            'http_method' => 'HTTP方法',
            'controller_method' => '控制器方法',
            'is_public' => '是否公开',
            'rate_limit' => '限流次数',
            'route_priority' => '路由优先级',
            'status' => '状态',
            'remark' => '备注',
            'data' => '权限数据',
            'ids' => '权限列表',
            'page' => '页码',
            'limit' => '每页数量',
            'sort_field' => '排序字段',
            'sort_order' => '排序方向',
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
        if (str_contains($uri, 'getTreeList') || str_contains($routeName, 'treeList')) {
            return 'treeList';
        }

        if (str_contains($uri, 'getInfo') || str_contains($uri, 'show') || str_contains($routeName, 'show')) {
            return 'info';
        }

        if (str_contains($uri, 'batchCreate')) {
            return 'batchCreate';
        }

        if (str_contains($uri, 'batchUpdate')) {
            return 'batchUpdate';
        }

        if (str_contains($uri, 'batchDelete')) {
            return 'batchDelete';
        }

        if (str_contains($uri, 'getOptions') || str_contains($uri, 'options')) {
            return 'options';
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
     * 获取树状列表验证规则
     */
    private function getTreeListRules(): array
    {
        return array_merge(
            $this->getPaginationRules(),
            $this->getSearchRules(),
            $this->getStatusRules(),
            [
                'perm_name' => 'nullable|string|max:100',
                'perm_code' => 'nullable|string|max:100',
                'parent_id' => 'nullable|integer|min:0',
                'api_path' => 'nullable|string|max:200',
                'http_method' => 'nullable|in:GET,POST,PUT,PATCH,DELETE,OPTIONS,HEAD',
                'is_public' => 'nullable|in:0,1',
                'sort_field' => 'nullable|string|in:id,perm_name,perm_code,parent_id,route_priority,status,create_time,update_time',
            ]
        );
    }

    /**
     * 获取详情验证规则
     */
    private function getInfoRules(): array
    {
        return [
            'id' => 'required|integer|min:1|exists:sys_permission_dict,id',
        ];
    }

    /**
     * 获取创建验证规则
     */
    private function getCreateRules(): array
    {
        return [
            'perm_name' => 'required|string|max:100',
            'perm_code' => 'required|string|max:100|regex:/^[a-zA-Z0-9_:-]+$/|unique:sys_permission_dict,perm_code',
            'parent_id' => 'nullable|integer|min:0',
            'api_path' => 'required|string|max:200',
            'http_method' => 'required|in:GET,POST,PUT,PATCH,DELETE,OPTIONS,HEAD',
            'controller_method' => 'required|string|max:100',
            'is_public' => 'nullable|in:0,1',
            'rate_limit' => 'nullable|integer|min:0',
            'route_priority' => 'nullable|integer|min:0',
            'status' => 'required|in:0,1',
            'remark' => 'nullable|string|max:500',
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
            'perm_name' => 'nullable|string|max:100',
            'perm_code' => 'nullable|string|max:100|regex:/^[a-zA-Z0-9_:-]+$/|unique:sys_permission_dict,perm_code,' . $id,
            'parent_id' => 'nullable|integer|min:0',
            'api_path' => 'nullable|string|max:200',
            'http_method' => 'nullable|in:GET,POST,PUT,PATCH,DELETE,OPTIONS,HEAD',
            'controller_method' => 'nullable|string|max:100',
            'is_public' => 'nullable|in:0,1',
            'rate_limit' => 'nullable|integer|min:0',
            'route_priority' => 'nullable|integer|min:0',
            'status' => 'nullable|in:0,1',
            'remark' => 'nullable|string|max:500',
        ];
    }

    /**
     * 获取批量创建验证规则
     */
    private function getBatchCreateRules(): array
    {
        return [
            'data' => 'required|array|min:1|max:100',
            'data.*.perm_name' => 'required|string|max:100',
            'data.*.perm_code' => 'required|string|max:100|regex:/^[a-zA-Z0-9_:-]+$/',
            'data.*.parent_id' => 'nullable|integer|min:0',
            'data.*.api_path' => 'required|string|max:200',
            'data.*.http_method' => 'required|in:GET,POST,PUT,PATCH,DELETE,OPTIONS,HEAD',
            'data.*.controller_method' => 'required|string|max:100',
            'data.*.is_public' => 'nullable|in:0,1',
            'data.*.rate_limit' => 'nullable|integer|min:0',
            'data.*.route_priority' => 'nullable|integer|min:0',
            'data.*.status' => 'nullable|in:0,1',
            'data.*.remark' => 'nullable|string|max:500',
        ];
    }

    /**
     * 获取批量更新验证规则
     */
    private function getBatchUpdateRules(): array
    {
        return [
            'data' => 'required|array|min:1|max:100',
            'data.*.id' => 'required|integer|min:1',
            'data.*.perm_name' => 'nullable|string|max:100',
            'data.*.perm_code' => 'nullable|string|max:100|regex:/^[a-zA-Z0-9_:-]+$/',
            'data.*.parent_id' => 'nullable|integer|min:0',
            'data.*.api_path' => 'nullable|string|max:200',
            'data.*.http_method' => 'nullable|in:GET,POST,PUT,PATCH,DELETE,OPTIONS,HEAD',
            'data.*.controller_method' => 'nullable|string|max:100',
            'data.*.is_public' => 'nullable|in:0,1',
            'data.*.rate_limit' => 'nullable|integer|min:0',
            'data.*.route_priority' => 'nullable|integer|min:0',
            'data.*.status' => 'nullable|in:0,1',
            'data.*.remark' => 'nullable|string|max:500',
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
     * 获取选项列表验证规则
     */
    private function getOptionsRules(): array
    {
        return [
            'parent_id' => 'nullable|integer|min:0',
            'status' => 'nullable|in:0,1',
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
