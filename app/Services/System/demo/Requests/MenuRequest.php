<?php
declare(strict_types=1);

namespace App\Services\System\demo\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Services\System\demo\DTO\MenuDTO;

/**
 * 菜单验证器 - 直接使用DTO进行验证和转换
 *
 * 优势：
 * 1. 类型安全 - 从请求到响应全程强类型约束
 * 2. 单一数据源 - 只需要维护DTO定义
 * 3. IDE友好 - 完整的类型提示
 * 4. 自动化 - DTO自动处理字段转换
 * 5. 复用性 - DTO可以在多个地方使用
 */
class MenuRequest extends FormRequest
{
    /**
     * 权限验证
     */
    public function authorize(): bool
    {
        return true; // 权限验证由中间件处理
    }

    /**
     * 验证规则 - 针对前端字段名
     */
    public function rules(): array
    {
        $method = $this->method();
        $uri = $this->route()->uri ?? '';

        // 根据不同的操作返回不同的验证规则
        if (str_contains($uri, 'tree') || str_contains($uri, 'list')) {
            return $this->getListRules();
        }

        if (str_contains($uri, 'create') && $method === 'POST') {
            return $this->getCreateRules();
        }

        if (str_contains($uri, 'update') && $method === 'POST') {
            return $this->getUpdateRules();
        }

        if (str_contains($uri, 'batchDelete')) {
            return $this->getBatchDeleteRules();
        }

        if (preg_match('/\/\d+$/', $uri) || str_contains($uri, 'show')) {
            return $this->getShowRules();
        }

        return [];
    }

    /**
     * 获取验证后的DTO对象 - 核心方法
     */
    public function getValidatedDto(): MenuDTO
    {
        $validated = $this->validated();

        // 直接创建DTO，前端字段 -> DTO属性（数据库字段名）
        return new MenuDTO(
            id: $validated['id'] ?? null,
            menu_code: $validated['menuCode'],
            menu_name: $validated['menuName'],
            type: $validated['type'],
            parent_id: $validated['parentId'] ?? 0,
            icon: $validated['icon'] ?? null,
            route: $validated['route'] ?? null,
            component: $validated['component'] ?? null,
            redirect: $validated['redirect'] ?? null,
            sort_order: $validated['sortOrder'] ?? 0,
            status: $validated['status'] ?? 1,
            is_public: $validated['isPublic'] ?? 1,
            is_hidden: $validated['isHidden'] ?? 0,
            description: $validated['description'] ?? null,
            created_by: null, // 创建时由系统设置
            updated_by: null, // 更新时由系统设置
            created_at: null, // 创建时由系统设置
            updated_at: null, // 更新时由系统设置
            permissions: $validated['permissions'] ?? []
        );
    }

    /**
     * 兼容现有Controller - 转换为数组
     * @param null $key
     * @param null $default
     */
    public function validated($key = null, $default = null): array
    {
        return $this->getValidatedDto()->toArray();
    }

    /**
     * 转换为数据库格式数组
     */
    public function getDatabaseData(): array
    {
        return $this->getValidatedDto()->toDatabaseArray();
    }

    // ==================== 验证规则方法 ====================

    /**
     * 菜单列表验证规则
     */
    private function getListRules(): array
    {
        return [
            // 搜索条件
            'menuName' => 'nullable|string|max:50',
            'menuCode' => 'nullable|string|max:50',
            'parentId' => 'nullable|integer|min:0',
            'type' => 'nullable|in:directory,menu,button',
            'status' => 'nullable|in:0,1',
            'isHidden' => 'nullable|boolean',
            'isPublic' => 'nullable|boolean',
            // 排序条件
            'sortField' => 'nullable|string|in:id,menuName,menuCode,sortOrder,createdAt,updatedAt',
            'sortOrder' => 'nullable|string|in:asc,desc',
        ];
    }

    /**
     * 创建菜单验证规则
     */
    private function getCreateRules(): array
    {
        return [
            'menuCode' => 'required|string|max:50|unique:sys_menus,menu_code',
            'menuName' => 'required|string|max:50',
            'parentId' => 'nullable|integer|min:0',
            'type' => 'required|in:directory,menu,button',
            'title' => 'nullable|string|max:100',
            'path' => 'nullable|string|max:255',
            'component' => 'nullable|string|max:255',
            'externalUrl' => 'nullable|string|max:255',
            'icon' => 'nullable|string|max:100',
            'sortOrder' => 'nullable|integer|min:0',
            'status' => 'nullable|integer|in:0,1',
            'isHidden' => 'nullable|boolean',
            'isPublic' => 'nullable|boolean',
            'description' => 'nullable|string|max:500',
            'permissions' => 'nullable|array',
            'permissions.*' => 'integer|min:1',
        ];
    }

    /**
     * 更新菜单验证规则
     */
    private function getUpdateRules(): array
    {
        return [
            'id' => 'required|integer|min:1',
            'menuCode' => 'required|string|max:50',
            'menuName' => 'required|string|max:50',
            'parentId' => 'nullable|integer|min:0',
            'type' => 'required|in:directory,menu,button',
            'title' => 'nullable|string|max:100',
            'path' => 'nullable|string|max:255',
            'component' => 'nullable|string|max:255',
            'externalUrl' => 'nullable|string|max:255',
            'icon' => 'nullable|string|max:100',
            'sortOrder' => 'nullable|integer|min:0',
            'status' => 'nullable|integer|in:0,1',
            'isHidden' => 'nullable|boolean',
            'isPublic' => 'nullable|boolean',
            'description' => 'nullable|string|max:500',
            'permissions' => 'nullable|array',
            'permissions.*' => 'integer|min:1',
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
     * 批量删除验证规则
     */
    private function getBatchDeleteRules(): array
    {
        return [
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|min:1',
        ];
    }

    // ==================== 错误消息 ====================

    /**
     * 获取验证错误消息
     */
    public function messages(): array
    {
        return [
            'menuCode.required' => '菜单标识码不能为空',
            'menuCode.string' => '菜单标识码必须是字符串',
            'menuCode.max' => '菜单标识码不能超过50个字符',
            'menuCode.unique' => '菜单标识码已存在',

            'menuName.required' => '菜单名称不能为空',
            'menuName.string' => '菜单名称必须是字符串',
            'menuName.max' => '菜单名称不能超过50个字符',

            'type.required' => '菜单类型不能为空',
            'type.in' => '菜单类型必须是directory、menu或button',

            'id.required' => 'ID不能为空',
            'id.integer' => 'ID必须是整数',
            'id.min' => 'ID必须大于0',

            'ids.required' => '删除ID列表不能为空',
            'ids.array' => '删除ID列表必须是数组',
            'ids.min' => '至少选择一个菜单',
            'ids.*.integer' => '删除ID必须是整数',
            'ids.*.min' => '删除ID必须大于0',

            'sortOrder.integer' => '排序号必须是整数',
            'sortOrder.min' => '排序号不能小于0',

            'status.integer' => '状态必须是整数',
            'status.in' => '状态必须是0(禁用)或1(启用)',

            'isHidden.boolean' => '隐藏状态必须是布尔值',
            'isPublic.boolean' => '公开状态必须是布尔值',

            'sortField.string' => '排序字段必须是字符串',
            'sortField.in' => '排序字段无效',

            'sortOrder.string' => '排序方向必须是字符串',
            'sortOrder.in' => '排序方向必须是asc或desc',
        ];
    }

    /**
     * 获取验证属性名称
     */
    public function attributes(): array
    {
        return [
            'menuCode' => '菜单标识码',
            'menuName' => '菜单名称',
            'parentId' => '父菜单ID',
            'type' => '菜单类型',
            'title' => '菜单标题',
            'path' => '路由路径',
            'component' => '组件路径',
            'externalUrl' => '外部链接',
            'icon' => '图标',
            'sortOrder' => '排序号',
            'status' => '状态',
            'isHidden' => '隐藏状态',
            'isPublic' => '公开状态',
            'description' => '描述',
            'ids' => '删除ID列表',
            'sortField' => '排序字段',
            'sortOrder' => '排序方向',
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
    }
}
