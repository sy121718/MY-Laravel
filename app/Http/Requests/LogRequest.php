<?php
declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 日志模块验证器
 * 统一处理所有日志相关接口的验证规则
 */
class LogRequest extends FormRequest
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
        $routeName = $this->route()->getName() ?? '';
        $method = $this->getMethod();
        
        // 根据路由名称或请求方法动态调整规则
        return match(true) {
            str_contains($routeName, 'loginList') || $this->routeIs('log.login-list') => $this->getLoginListRules(),
            str_contains($routeName, 'attemptList') || $this->routeIs('log.attempt-list') => $this->getAttemptListRules(),
            str_contains($routeName, 'operationList') || $this->routeIs('log.operation-list') => $this->getOperationListRules(),
            str_contains($routeName, 'sensitiveList') || $this->routeIs('log.sensitive-list') => $this->getSensitiveListRules(),
            str_contains($routeName, 'passwordResetList') || $this->routeIs('log.password-reset-list') => $this->getPasswordResetListRules(),
            str_contains($routeName, 'securityList') || $this->routeIs('log.security-list') => $this->getSecurityListRules(),
            str_contains($routeName, 'statistics') || $this->routeIs('log.statistics') => $this->getStatisticsRules(),
            str_contains($routeName, 'clean') || $this->routeIs('log.clean') => $this->getCleanRules(),
            default => $this->getDefaultRules(),
        };
    }

    /**
     * 登录日志列表验证规则
     */
    private function getLoginListRules(): array
    {
        return [
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
            'user_id' => 'nullable|integer|min:1',
            'username' => 'nullable|string|max:50',
            'ip_address' => 'nullable|ip',
            'status' => 'nullable|in:0,1',
            'date_from' => 'nullable|date|before_or_equal:date_to',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'device_type' => 'nullable|string|in:web,mobile,app,api',
            'location' => 'nullable|string|max:100',
            // 排序条件（登录日志可排序字段）
            'id' => 'nullable|in:asc,desc',
            'login_time' => 'nullable|in:asc,desc',
        ];
    }

    /**
     * 登录尝试日志列表验证规则
     */
    private function getAttemptListRules(): array
    {
        return [
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
            'username' => 'nullable|string|max:50',
            'ip_address' => 'nullable|ip',
            'date_from' => 'nullable|date|before_or_equal:date_to',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'device_type' => 'nullable|string|in:web,mobile,app,api',
            'location' => 'nullable|string|max:100',
            // 排序条件（登录尝试日志可排序字段）
            'id' => 'nullable|in:asc,desc',
            'login_time' => 'nullable|in:asc,desc',
        ];
    }

    /**
     * 操作日志列表验证规则
     */
    private function getOperationListRules(): array
    {
        return [
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
            'admin_id' => 'nullable|integer|min:1',
            'menu_id' => 'nullable|integer|min:1',
            'operation' => 'nullable|string|max:50',
            'api_path' => 'nullable|string|max:200',
            'http_method' => 'nullable|string|in:GET,POST,PUT,DELETE,PATCH',
            'ip' => 'nullable|ip',
            'result' => 'nullable|in:success,error',
            'date_from' => 'nullable|date|before_or_equal:date_to',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            // 排序条件（操作日志可排序字段）
            'id' => 'nullable|in:asc,desc',
            'admin_id' => 'nullable|in:asc,desc',
            'operation' => 'nullable|in:asc,desc',
            'result' => 'nullable|in:asc,desc',
            'execution_time' => 'nullable|in:asc,desc',
            'create_time' => 'nullable|in:asc,desc',
        ];
    }

    /**
     * 敏感操作日志列表验证规则
     */
    private function getSensitiveListRules(): array
    {
        return [
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
            'admin_id' => 'nullable|integer|min:1',
            'operation' => 'nullable|string|max:50',
            'date_from' => 'nullable|date|before_or_equal:date_to',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            // 排序条件（敏感操作日志可排序字段）
            'id' => 'nullable|in:asc,desc',
            'admin_id' => 'nullable|in:asc,desc',
            'operation' => 'nullable|in:asc,desc',
            'create_time' => 'nullable|in:asc,desc',
        ];
    }

    /**
     * 密码重置日志列表验证规则
     */
    private function getPasswordResetListRules(): array
    {
        return [
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
            'admin_id' => 'nullable|integer|min:1',
            'date_from' => 'nullable|date|before_or_equal:date_to',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            // 排序条件（密码重置日志可排序字段）
            'id' => 'nullable|in:asc,desc',
            'admin_id' => 'nullable|in:asc,desc',
            'create_time' => 'nullable|in:asc,desc',
        ];
    }

    /**
     * 用户安全日志列表验证规则
     */
    private function getSecurityListRules(): array
    {
        return [
            'user_id' => 'required|integer|min:1',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
            'date_from' => 'nullable|date|before_or_equal:date_to',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'log_type' => 'nullable|string|in:login,operation,all',
            // 排序条件（统计数据，一般按时间排序）
            'time' => 'nullable|in:asc,desc',
            'type' => 'nullable|in:asc,desc',
        ];
    }

    /**
     * 日志统计验证规则
     */
    private function getStatisticsRules(): array
    {
        return [
            'date_range' => 'nullable|integer|min:1|max:365',
            'date_from' => 'nullable|date|before_or_equal:date_to',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'stat_type' => 'nullable|string|in:login,operation,user,all',
            'group_by' => 'nullable|string|in:day,week,month',
        ];
    }

    /**
     * 日志清理验证规则
     */
    private function getCleanRules(): array
    {
        return [
            'days' => 'required|integer|min:30|max:3650', // 最少30天，最多10年
            'log_type' => 'required|string|in:login,operation,all',
            'confirm' => 'required|boolean|accepted', // 必须确认清理操作
        ];
    }

    /**
     * 默认验证规则
     */
    private function getDefaultRules(): array
    {
        return [
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
            // 清理操作不需要排序参数
        ];
    }

    /**
     * 获取验证错误消息
     */
    public function messages(): array
    {
        return [
            'page.integer' => '页码必须是整数',
            'page.min' => '页码必须大于0',
            'limit.integer' => '每页数量必须是整数',
            'limit.min' => '每页数量必须大于0',
            'limit.max' => '每页数量不能超过100',
            'user_id.required' => '用户ID不能为空',
            'user_id.integer' => '用户ID必须是整数',
            'user_id.min' => '用户ID必须大于0',
            'username.string' => '用户名必须是字符串',
            'username.max' => '用户名不能超过50个字符',
            'ip_address.ip' => 'IP地址格式不正确',
            'status.in' => '状态必须是0或1',
            'date_from.date' => '开始日期格式不正确',
            'date_to.date' => '结束日期格式不正确',
            'date_from.before_or_equal' => '开始日期不能晚于结束日期',
            'date_to.after_or_equal' => '结束日期不能早于开始日期',
            'device_type.in' => '设备类型必须是：web,mobile,app,api',
            'location.string' => '登录位置必须是字符串',
            'location.max' => '登录位置不能超过100个字符',
            'admin_id.integer' => '管理员ID必须是整数',
            'admin_id.min' => '管理员ID必须大于0',
            'menu_id.integer' => '菜单ID必须是整数',
            'menu_id.min' => '菜单ID必须大于0',
            'operation.string' => '操作类型必须是字符串',
            'operation.max' => '操作类型不能超过50个字符',
            'api_path.string' => 'API路径必须是字符串',
            'api_path.max' => 'API路径不能超过200个字符',
            'http_method.in' => 'HTTP方法必须是：GET,POST,PUT,DELETE,PATCH',
            'ip.ip' => 'IP地址格式不正确',
            'result.in' => '执行结果必须是：success,error',
            'date_range.integer' => '日期范围必须是整数',
            'date_range.min' => '日期范围必须大于0',
            'date_range.max' => '日期范围不能超过365天',
            'stat_type.in' => '统计类型必须是：login,operation,user,all',
            'group_by.in' => '分组方式必须是：day,week,month',
            'days.required' => '清理天数不能为空',
            'days.integer' => '清理天数必须是整数',
            'days.min' => '清理天数不能少于30天',
            'days.max' => '清理天数不能超过3650天',
            'log_type.required' => '日志类型不能为空',
            'log_type.in' => '日志类型必须是：login,operation,all',
            'confirm.required' => '必须确认清理操作',
            'confirm.accepted' => '必须同意执行清理操作',
            'sort_field.string' => '排序字段必须是字符串',
            'sort_field.in' => '排序字段不支持',
            'sort_order.in' => '排序方向必须是：asc,desc',
        ];
    }

    /**
     * 获取验证属性名称
     */
    public function attributes(): array
    {
        return [
            'page' => '页码',
            'limit' => '每页数量',
            'user_id' => '用户ID',
            'username' => '用户名',
            'ip_address' => 'IP地址',
            'status' => '状态',
            'date_from' => '开始日期',
            'date_to' => '结束日期',
            'device_type' => '设备类型',
            'location' => '登录位置',
            'admin_id' => '管理员ID',
            'menu_id' => '菜单ID',
            'operation' => '操作类型',
            'api_path' => 'API路径',
            'http_method' => 'HTTP方法',
            'ip' => 'IP地址',
            'result' => '执行结果',
            'date_range' => '日期范围',
            'stat_type' => '统计类型',
            'group_by' => '分组方式',
            'days' => '清理天数',
            'log_type' => '日志类型',
            'confirm' => '确认操作',
            'sort_field' => '排序字段',
            'sort_order' => '排序方向',
        ];
    }

    /**
     * 准备验证数据 - 处理路由参数
     */
    protected function prepareForValidation()
    {
        // 将路由参数合并到验证数据中
        if ($this->route('id')) {
            $this->merge(['id' => $this->route('id')]);
        }
        
        if ($this->route('user_id')) {
            $this->merge(['user_id' => $this->route('user_id')]);
        }
    }
}
