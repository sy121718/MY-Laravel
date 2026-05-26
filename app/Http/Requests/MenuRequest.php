<?php
declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\BaseRequest;
use App\Service\Menu\Dto\CreateMenuDto;
use App\Service\Menu\Dto\UpdateMenuDto;

/**
 * 菜单请求验证器
 * 字段定义来源 DTO：CreateMenuDto, UpdateMenuDto
 */
class MenuRequest extends BaseRequest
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
            str_contains($uri, 'create') && $method === 'POST' => CreateMenuDto::class,
            str_contains($uri, 'update') && $method === 'POST' => UpdateMenuDto::class,
            default => null,
        };
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        $rules = [];

        // 根据路由名称或请求参数判断场景
        $routeName = $this->route()->getName() ?? '';
        $action = $this->input('action') ?? $this->getRouteAction();

        return match($action) {
            'treeList', 'list' => $this->getTreeListRules(),
            'info', 'show' => $this->getInfoRules(),
            'create' => $this->getCreateRules(),
            'update' => $this->getUpdateRules(),
            'batchDelete' => $this->getBatchDeleteRules(),
            'removePermission' => $this->getRemovePermissionRules(),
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
            'id.required' => '菜单ID不能为空',
            'id.integer' => '菜单ID必须是整数',
            'id.min' => '菜单ID必须大于0',
            'id.exists' => '菜单不存在',

            // 菜单基本信息
            'menu_code.required' => '菜单标识码不能为空',
            'menu_code.string' => '菜单标识码必须是字符串',
            'menu_code.max' => '菜单标识码不能超过50个字符',
            'menu_code.alpha_dash' => '菜单标识码只能包含字母、数字、下划线和破折号',
            'menu_code.unique' => '菜单标识码已存在',

            'menu_name.required' => '菜单名称不能为空',
            'menu_name.string' => '菜单名称必须是字符串',
            'menu_name.max' => '菜单名称不能超过100个字符',

            'parent_id.integer' => '父级菜单ID必须是整数',
            'parent_id.min' => '父级菜单ID必须大于等于0',
            'parent_id.exists' => '父级菜单不存在',

            'type.required' => '菜单类型不能为空',
            'type.in' => '菜单类型必须是：1=目录(Directory)、2=菜单(Menu)、3=外链(Link)、4=iframe、5=按钮(Button)',

            'title.string' => '菜单标题必须是字符串',
            'title.max' => '菜单标题不能超过100个字符',

            'path.string' => '路由路径必须是字符串',
            'path.max' => '路由路径不能超过200个字符',

            'component.string' => '组件路径必须是字符串',
            'component.max' => '组件路径不能超过200个字符',

            'external_url.string' => '外部链接必须是字符串',
            'external_url.url' => '外部链接格式不正确',
            'external_url.max' => '外部链接不能超过500个字符',

            'icon.string' => '图标必须是字符串',
            'icon.max' => '图标不能超过50个字符',

            'sort_order.integer' => '排序必须是整数',
            'sort_order.min' => '排序必须大于等于0',

            'status.required' => '状态不能为空',
            'status.in' => '状态必须是0或1',

            // 权限相关
            'permission_ids.array' => '权限ID列表必须是数组',
            'permission_ids.*.integer' => '权限ID必须是整数',
            'permission_ids.*.min' => '权限ID必须大于0',

            'permission_id.required' => '权限ID不能为空',
            'permission_id.integer' => '权限ID必须是整数',
            'permission_id.min' => '权限ID必须大于0',

            'menu_id.required' => '菜单ID不能为空',
            'menu_id.integer' => '菜单ID必须是整数',
            'menu_id.min' => '菜单ID必须大于0',

            // 批量操作
            'ids.required' => '请选择要操作的菜单',
            'ids.array' => 'ID列表必须是数组',
            'ids.min' => '至少选择1个菜单',
            'ids.max' => '最多选择100个菜单',
            'ids.*.integer' => '菜单ID必须是整数',
            'ids.*.min' => '菜单ID必须大于0',

            // 查询参数
            'page.integer' => '页码必须是整数',
            'page.min' => '页码必须大于0',
            'limit.integer' => '每页数量必须是整数',
            'limit.min' => '每页数量必须大于0',
            'limit.max' => '每页数量不能超过100',

            'sort_field.string' => '排序字段必须是字符串',
            'sort_field.in' => '排序字段必须是：id,menu_name,parent_id,type,sort_order,status,create_time,update_time',
            'sort_order.in' => '排序方向必须是：asc,desc',
        ];
    }

    /**
     * 获取验证属性名称
     */
    public function attributes(): array
    {
        return [
            'id' => '菜单ID',
            'menu_code' => '菜单标识码',
            'menu_name' => '菜单名称',
            'parent_id' => '父级菜单',
            'type' => '菜单类型',
            'title' => '菜单标题',
            'path' => '路由路径',
            'component' => '组件路径',
            'external_url' => '外部链接',
            'icon' => '图标',
            'sort_order' => '排序',
            'status' => '状态',
            'is_system' => '系统菜单',
            'is_hidden' => '是否隐藏',
            'keep_alive' => '是否缓存',
            'show_tab' => '显示标签页',
            'remark' => '备注',
            'permission_ids' => '权限列表',
            'permission_id' => '权限ID',
            'menu_id' => '菜单ID',
            'ids' => '菜单列表',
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
        if (str_contains($uri, 'getTreeList') || str_contains($routeName, 'treeList')) {
            return 'treeList';
        }

        if (str_contains($uri, 'getInfo') || str_contains($uri, 'show') || str_contains($routeName, 'show')) {
            return 'info';
        }

        if (str_contains($uri, 'create') && $method === 'POST') {
            return 'create';
        }

        if (str_contains($uri, 'update') && $method === 'POST') {
            return 'update';
        }

        if (str_contains($uri, 'batchDelete')) {
            return 'batchDelete';
        }

        if (str_contains($uri, 'removePermission')) {
            return 'removePermission';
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
            [
                // 条件查询参数
                'menu_code' => 'nullable|string|max:50',
                'menu_name' => 'nullable|string|max:100',
                'parent_id' => 'nullable|integer|min:0',
                'type' => 'nullable|in:1,2,3,4,5',
                'status' => 'nullable|in:0,1',
                'is_system' => 'nullable|in:0,1',
                'is_hidden' => 'nullable|in:0,1',

                // 时间范围查询参数（支持时间字符串格式 Y-m-d H:i:s）
                'create_time_min' => 'nullable|date_format:Y-m-d H:i:s',
                'create_time_max' => 'nullable|date_format:Y-m-d H:i:s',
                'update_time_min' => 'nullable|date_format:Y-m-d H:i:s',
                'update_time_max' => 'nullable|date_format:Y-m-d H:i:s',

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
            'id' => 'required|integer|min:1|exists:sys_menus,id',
        ];
    }

    /**
     * 获取创建验证规则
     */
    private function getCreateRules(): array
    {
        return [
            'menu_code' => 'required|string|max:50|alpha_dash|unique:sys_menus,menu_code',
            'menu_name' => 'required|string|max:100',
            'parent_id' => 'nullable|integer|min:0',
            'type' => 'required|in:1,2,3,4,5',
            'title' => 'nullable|string|max:100',
            'path' => 'nullable|string|max:200',
            'component' => 'nullable|string|max:200',
            'external_url' => 'nullable|string|url|max:500',
            'icon' => 'nullable|string|max:50',
            'sort_order' => 'nullable|integer|min:0',
            'status' => 'required|in:0,1',
            'permission_ids' => 'nullable|array',
            'permission_ids.*' => 'integer|min:1',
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
            'menu_code' => 'nullable|string|max:50|alpha_dash|unique:sys_menus,menu_code,' . $id,
            'menu_name' => 'nullable|string|max:100',
            'parent_id' => 'nullable|integer|min:0',
            'type' => 'nullable|in:1,2,3,4,5',
            'title' => 'nullable|string|max:100',
            'path' => 'nullable|string|max:200',
            'component' => 'nullable|string|max:200',
            'external_url' => 'nullable|string|url|max:500',
            'icon' => 'nullable|string|max:50',
            'sort_order' => 'nullable|integer|min:0',
            'status' => 'nullable|in:0,1',
            'permission_ids' => 'nullable|array',
            'permission_ids.*' => 'integer|min:1',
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
     * 获取删除权限关联验证规则
     */
    private function getRemovePermissionRules(): array
    {
        return [
            'menu_id' => 'required|integer|min:1',
            'permission_id' => 'required|integer|min:1',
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
