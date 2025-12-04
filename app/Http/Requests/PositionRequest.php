<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 岗位请求验证器
 */
class PositionRequest extends FormRequest
{
    /**
     * 确定用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        return true;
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
            'options' => $this->getOptionsRules(),
            'positionsByDept' => $this->getPositionsByDeptRules(),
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
            'id.required' => '岗位ID不能为空',
            'id.integer' => '岗位ID必须是整数',
            'id.min' => '岗位ID必须大于0',
            
            // 岗位基本信息
            'position_name.required' => '岗位名称不能为空',
            'position_name.string' => '岗位名称必须是字符串',
            'position_name.max' => '岗位名称不能超过100个字符',
            
            'position_code.required' => '岗位标识不能为空',
            'position_code.string' => '岗位标识必须是字符串',
            'position_code.max' => '岗位标识不能超过50个字符',
            'position_code.alpha_dash' => '岗位标识只能包含字母、数字、下划线和破折号',
            'position_code.unique' => '岗位标识已存在',
            
            'dept_id.required' => '所属部门不能为空',
            'dept_id.integer' => '部门ID必须是整数',
            'dept_id.min' => '部门ID必须大于0',
            'dept_id.exists' => '所属部门不存在',
            
            'sort_order.integer' => '排序必须是整数',
            'sort_order.min' => '排序必须大于等于0',
            
            'status.required' => '状态不能为空',
            'status.in' => '状态必须是0或1',
            
            'remark.string' => '备注必须是字符串',
            'remark.max' => '备注不能超过500个字符',
            
            // 批量操作
            'ids.required' => '请选择要操作的岗位',
            'ids.array' => 'ID列表必须是数组',
            'ids.min' => '至少选择1个岗位',
            'ids.max' => '最多选择100个岗位',
            'ids.*.integer' => '岗位ID必须是整数',
            'ids.*.min' => '岗位ID必须大于0',
            
            // 管理员岗位分配
            'admin_id.required' => '管理员ID不能为空',
            'admin_id.integer' => '管理员ID必须是整数',
            'admin_id.min' => '管理员ID必须大于0',
            'admin_id.exists' => '管理员不存在',
            
            'position_ids.required' => '请选择要分配的岗位',
            'position_ids.array' => '岗位ID列表必须是数组',
            'position_ids.min' => '至少选择1个岗位',
            'position_ids.*.integer' => '岗位ID必须是整数',
            'position_ids.*.min' => '岗位ID必须大于0',
            
            'position_id.required' => '岗位ID不能为空',
            'position_id.integer' => '岗位ID必须是整数',
            'position_id.min' => '岗位ID必须大于0',
            
            'main_position_id.integer' => '主岗位ID必须是整数',
            'main_position_id.min' => '主岗位ID必须大于0',
            
            // 查询参数
            'page.integer' => '页码必须是整数',
            'page.min' => '页码必须大于0',
            'limit.integer' => '每页数量必须是整数',
            'limit.min' => '每页数量必须大于0',
            'limit.max' => '每页数量不能超过100',
            
            'sort_field.string' => '排序字段必须是字符串',
            'sort_field.in' => '排序字段必须是：id,position_name,dept_id,sort_order,status,create_time,update_time',
            'sort_order.in' => '排序方向必须是：asc,desc',
        ];
    }

    /**
     * 获取验证属性名称
     */
    public function attributes(): array
    {
        return [
            'id' => '岗位ID',
            'position_name' => '岗位名称',
            'position_code' => '岗位标识',
            'dept_id' => '所属部门',
            'sort_order' => '排序',
            'status' => '状态',
            'remark' => '备注',
            'ids' => '岗位列表',
            'admin_id' => '管理员ID',
            'position_ids' => '岗位列表',
            'position_id' => '岗位ID',
            'main_position_id' => '主岗位',
            'page' => '页码',
            'limit' => '每页数量',
            'sort_field' => '排序字段',
        ];
    }

    /**
     * 准备验证数据 - 将路由参数合并到验证数据中
     */
    protected function prepareForValidation()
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
        
        if (str_contains($uri, 'getInfo') || str_contains($uri, 'show') || str_contains($routeName, 'show')) {
            return 'info';
        }
        
        if (str_contains($uri, 'batchDelete')) {
            return 'batchDelete';
        }
        
        if (str_contains($uri, 'getOptions') || str_contains($uri, 'options')) {
            return 'options';
        }
        
        if (str_contains($uri, 'getPositionsByDept') || str_contains($uri, 'positionsByDept')) {
            return 'positionsByDept';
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
        return [
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
            'position_name' => 'nullable|string|max:100',
            'position_code' => 'nullable|string|max:50',
            'dept_id' => 'nullable|integer|min:1',
            'status' => 'nullable|in:0,1',
            // 排序条件（只有这些字段可以排序）
            'id' => 'nullable|in:asc,desc',
            'sort_order' => 'nullable|in:asc,desc',
            'create_time' => 'nullable|in:asc,desc',
            'update_time' => 'nullable|in:asc,desc',
        ];
    }

    /**
     * 获取详情验证规则
     */
    private function getInfoRules(): array
    {
        return [
            'id' => 'required|integer|min:1|exists:sys_position,id',
        ];
    }

    /**
     * 获取创建验证规则
     */
    private function getCreateRules(): array
    {
        return [
            'position_name' => 'required|string|max:100',
            'position_code' => 'required|string|max:50|alpha_dash|unique:sys_position,position_code',
            'dept_id' => 'required|integer|min:1|exists:sys_department,id',
            'sort_order' => 'nullable|integer|min:0',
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
            'position_name' => 'nullable|string|max:100',
            'position_code' => 'nullable|string|max:50|alpha_dash|unique:sys_position,position_code,' . $id,
            'dept_id' => 'nullable|integer|min:1|exists:sys_department,id',
            'sort_order' => 'nullable|integer|min:0',
            'status' => 'nullable|in:0,1',
            'remark' => 'nullable|string|max:500',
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
            'dept_id' => 'nullable|integer|min:1',
            'status' => 'nullable|in:0,1',
        ];
    }

    /**
     * 获取根据部门获取岗位验证规则
     */
    private function getPositionsByDeptRules(): array
    {
        return [
            'dept_id' => 'required|integer|min:1',
        ];
    }

    /**
     * 获取分配岗位给管理员验证规则
     */
    private function getAssignToAdminRules(): array
    {
        return [
            'admin_id' => 'required|integer|min:1|exists:sys_admin,id',
            'position_ids' => 'required|array|min:1',
            'position_ids.*' => 'integer|min:1|exists:sys_position,id',
            'main_position_id' => 'nullable|integer|min:1|exists:sys_position,id',
        ];
    }

    /**
     * 获取移除管理员岗位验证规则
     */
    private function getRemoveFromAdminRules(): array
    {
        return [
            'admin_id' => 'required|integer|min:1|exists:sys_admin,id',
            'position_id' => 'required|integer|min:1|exists:sys_position,id',
        ];
    }

    /**
     * 获取默认验证规则
     */
    private function getDefaultRules(): array
    {
        return [
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
        ];
    }
}
