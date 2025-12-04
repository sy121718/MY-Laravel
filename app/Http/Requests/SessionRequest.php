<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 会话请求验证器
 */
class SessionRequest extends FormRequest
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
            'kickout' => $this->getKickoutRules(),
            'batchKickout' => $this->getBatchKickoutRules(),
            'statistics' => $this->getStatisticsRules(),
            'clean' => $this->getCleanRules(),
            'adminSessions' => $this->getAdminSessionsRules(),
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
            'id.required' => '会话ID不能为空',
            'id.integer' => '会话ID必须是整数',
            'id.min' => '会话ID必须大于0',
            'id.exists' => '会话不存在',
            
            // 管理员ID
            'admin_id.required' => '管理员ID不能为空',
            'admin_id.integer' => '管理员ID必须是整数',
            'admin_id.min' => '管理员ID必须大于0',
            'admin_id.exists' => '管理员不存在',
            
            // 设备类型
            'device_type.string' => '设备类型必须是字符串',
            'device_type.max' => '设备类型不能超过50个字符',
            'device_type.in' => '设备类型必须是：web,mobile,desktop,tablet',
            
            // IP地址
            'login_ip.string' => '登录IP必须是字符串',
            'login_ip.ip' => '登录IP格式不正确',
            'login_ip.max' => '登录IP不能超过45个字符',
            
            // 状态
            'status.in' => '状态必须是0或1',
            
            // 时间相关
            'start_time.date' => '开始时间格式不正确',
            'end_time.date' => '结束时间格式不正确',
            'end_time.after_or_equal' => '结束时间必须大于等于开始时间',
            
            'start_date.date' => '开始日期格式不正确',
            'start_date.date_format' => '开始日期格式必须是Y-m-d',
            'end_date.date' => '结束日期格式不正确',
            'end_date.date_format' => '结束日期格式必须是Y-m-d',
            'end_date.after_or_equal' => '结束日期必须大于等于开始日期',
            
            // 批量操作
            'ids.required' => '请选择要操作的会话',
            'ids.array' => 'ID列表必须是数组',
            'ids.min' => '至少选择1个会话',
            'ids.max' => '最多选择100个会话',
            'ids.*.integer' => '会话ID必须是整数',
            'ids.*.min' => '会话ID必须大于0',
            'ids.*.exists' => '会话不存在',
            
            // 查询参数
            'page.integer' => '页码必须是整数',
            'page.min' => '页码必须大于0',
            'limit.integer' => '每页数量必须是整数',
            'limit.min' => '每页数量必须大于0',
            'limit.max' => '每页数量不能超过100',
            
            'sort_field.string' => '排序字段必须是字符串',
            'sort_field.in' => '排序字段必须是：id,login_time,last_active_time,expires_at,create_time',
            'sort_order.in' => '排序方向必须是：asc,desc',
            
            // 其他参数
            'active_only.boolean' => '活跃会话筛选必须是布尔值',
        ];
    }

    /**
     * 获取验证属性名称
     */
    public function attributes(): array
    {
        return [
            'id' => '会话ID',
            'admin_id' => '管理员ID',
            'device_type' => '设备类型',
            'login_ip' => '登录IP',
            'status' => '状态',
            'start_time' => '开始时间',
            'end_time' => '结束时间',
            'start_date' => '开始日期',
            'end_date' => '结束日期',
            'ids' => '会话列表',
            'page' => '页码',
            'limit' => '每页数量',
            'sort_field' => '排序字段',
            'sort_order' => '排序方向',
            'active_only' => '活跃会话筛选',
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
        if (str_contains($uri, 'statistics')) {
            return 'statistics';
        }
        
        if (str_contains($uri, 'batchKickout')) {
            return 'batchKickout';
        }
        
        if (str_contains($uri, 'kickout')) {
            return 'kickout';
        }
        
        if (str_contains($uri, 'clean')) {
            return 'clean';
        }
        
        if (str_contains($uri, 'getAdminSessions') || str_contains($uri, 'adminSessions')) {
            return 'adminSessions';
        }
        
        if (str_contains($uri, 'show') || str_contains($routeName, 'show')) {
            return 'info';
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
            'admin_id' => 'nullable|integer|min:1',
            'device_type' => 'nullable|string|max:50|in:web,mobile,desktop,tablet',
            'login_ip' => 'nullable|string|max:45',
            'status' => 'nullable|in:0,1',
            'start_time' => 'nullable|date',
            'end_time' => 'nullable|date|after_or_equal:start_time',
            'active_only' => 'nullable|boolean',
            // 排序条件（只有这些字段可以排序）
            'id' => 'nullable|in:asc,desc',
            'login_time' => 'nullable|in:asc,desc',
            'last_active_time' => 'nullable|in:asc,desc',
            'expires_at' => 'nullable|in:asc,desc',
            'create_time' => 'nullable|in:asc,desc',
        ];
    }

    /**
     * 获取详情验证规则
     */
    private function getInfoRules(): array
    {
        return [
            'id' => 'required|integer|min:1|exists:sys_admin_sessions,id',
        ];
    }

    /**
     * 获取强制下线验证规则
     */
    private function getKickoutRules(): array
    {
        return [
            'id' => 'required|integer|min:1|exists:sys_admin_sessions,id',
        ];
    }

    /**
     * 获取批量强制下线验证规则
     */
    private function getBatchKickoutRules(): array
    {
        return [
            'ids' => 'required|array|min:1|max:100',
            'ids.*' => 'integer|min:1|exists:sys_admin_sessions,id',
        ];
    }

    /**
     * 获取统计信息验证规则
     */
    private function getStatisticsRules(): array
    {
        return [
            'start_date' => 'nullable|date|date_format:Y-m-d',
            'end_date' => 'nullable|date|date_format:Y-m-d|after_or_equal:start_date',
        ];
    }

    /**
     * 获取清理过期会话验证规则
     */
    private function getCleanRules(): array
    {
        return [
            // 清理操作通常不需要额外参数
            'force' => 'nullable|boolean',
        ];
    }

    /**
     * 获取管理员会话验证规则
     */
    private function getAdminSessionsRules(): array
    {
        return [
            'admin_id' => 'required|integer|min:1|exists:sys_admin,id',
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
