<?php
declare(strict_types=1);

namespace App\Services\Ops;

use App\Models\Log\SysLoginLogModel;
use App\Models\Log\SysOperationLogsModel;
use App\Models\System\SysAdminModel;
use Illuminate\Support\Facades\DB;

/**
 * 统一日志管理服务
 * 按照三层架构规范实现：业务逻辑、数据组装、事务处理
 */
class LogService
{
    public function __construct(
        // protected IPQuery $ipQuery, // 已移除IP查询依赖
        protected SysLoginLogModel $loginLogModel,
        protected SysOperationLogsModel $operationLogModel,
    ) {}

    // ==================== 系统登录日志 (sys_login_log) ====================

    /**
     * 记录登录日志
     * @param array $data ['user_id', 'username', 'status', 'msg', 'session_id']
     * @return bool
     */
    public function recordLoginLog(array $data): bool
    {
        try {
            $logData = [
                'user_id' => $data['user_id'] ?? null,
                'username' => $data['username'],
                'ip_address' => request()->ip(),
                'location' => '未知',
                'user_agent' => request()->userAgent() ?? '',
                'device_type' => $this->getDeviceType(),
                'login_time' => time() * 1000,
                'status' => $data['status'],
                'msg' => $data['msg'] ?? '',
                'session_id' => $data['session_id'] ?? null
            ];
            
            $this->loginLogModel->create($logData);
            return true;
            
        } catch (\Exception $e) {
            // 记录日志失败不应影响主业务
            \Illuminate\Support\Facades\Log::error('登录日志记录失败', [
                'error' => $e->getMessage(),
                'data' => $data
            ]);
            return false;
        }
    }

    /**
     * 构建登录日志数据（供Job类使用）
     * @param array $data ['user_id', 'username', 'status', 'msg', 'session_id']
     * @return array
     */
    public function buildLoginLogData(array $data): array
    {
        try {
            return [
                'user_id' => $data['user_id'] ?? null,
                'username' => $data['username'],
                'ip_address' => request()->ip(),
                'location' => '未知', // 直接设置默认值，不调用IP查询
                'user_agent' => request()->header('user-agent', ''),
                'device_type' => $this->getDeviceType(),
                'login_time' => time() * 1000,
                'status' => $data['status'],
                'msg' => $data['msg'] ?? '',
                'session_id' => $data['session_id'] ?? null
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }



    /**
     * 记录操作日志
     * @param array $data ['operation', 'api_path', 'http_method', 'request_data', 'response_data', 'result', 'content', 'execution_time', 'menu_id', 'perm_dict_id', 'service_method']
     * @return bool
     */
    public function recordOperationLog(array $data): bool
    {
        try {
            $logData = [
                'admin_id' => auth('admin')->id(),
                'menu_id' => $data['menu_id'] ?? null,
                'perm_dict_id' => $data['perm_dict_id'] ?? null,
                'service_method' => $data['service_method'] ?? '',
                'operation' => $data['operation'],
                'api_path' => $data['api_path'] ?? request()->path(),
                'http_method' => $data['http_method'] ?? request()->method(),
                'request_data' => isset($data['request_data']) ? json_encode($data['request_data']) : null,
                'response_data' => isset($data['response_data']) ? json_encode($data['response_data']) : null,
                'ip' => request()->ip() ?? '0.0.0.0',
                'location' => $data['location'] ?? '未知',
                'user_agent' => request()->userAgent() ?? '',
                'result' => $data['result'] ?? 1,
                'content' => $data['content'] ?? '',
                'execution_time' => $data['execution_time'] ?? null,
                'create_by' => auth('admin')->id(),
                'create_time' => time() * 1000,
            ];
            
            $this->operationLogModel->create($logData);
            return true;
            
        } catch (\Exception $e) {
            // 记录日志失败不应影响主业务
            \Illuminate\Support\Facades\Log::error('操作日志记录失败', [
                'error' => $e->getMessage(),
                'data' => $data
            ]);
            return false;
        }
    }

    /**
     * 构建操作日志数据（供Job类使用）
     * @param array $data ['operation', 'api_path', 'http_method', 'request_data', 'response_data', 'result', 'content', 'execution_time', 'menu_id', 'perm_dict_id', 'service_method']
     * @return array
     */
    public function buildOperationLogData(array $data): array
    {
        try {
            return [
                'admin_id' => $this->loginLogModel->getCurrentAdminId(),
                'menu_id' => $data['menu_id'] ?? null,
                'perm_dict_id' => $data['perm_dict_id'] ?? null,
                'service_method' => $data['service_method'] ?? '',
                'operation' => $data['operation'],
                'api_path' => $data['api_path'] ?? '',
                'http_method' => $data['http_method'] ?? request()->method(),
                'request_data' => json_encode($data['request_data'] ?? []),
                'response_data' => json_encode($data['response_data'] ?? []),
                'ip' => request()->ip(),
                'location' => '未知', // 直接设置默认值，不调用IP查询
                'user_agent' => request()->header('user-agent', ''),
                'result' => $data['result'] ?? 1,
                'content' => $data['content'] ?? '',
                'execution_time' => $data['execution_time'] ?? null
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * 构建敏感操作日志数据（供Job类使用）
     * @param array $data ['operation_type', 'operation_desc', 'target_table', 'target_id', 'old_data', 'new_data', 'risk_level', 'status', 'remark']
     * @return array
     */
    public function buildSensitiveLogData(array $data): array
    {
        try {
            return [
                'user_id' => $this->loginLogModel->getCurrentAdminId(),
                'operation_type' => $data['operation_type'],
                'operation_desc' => $data['operation_desc'],
                'target_table' => $data['target_table'] ?? null,
                'target_id' => $data['target_id'] ?? null,
                'old_data' => json_encode($data['old_data'] ?? []),
                'new_data' => json_encode($data['new_data'] ?? []),
                'ip_address' => request()->ip(),
                'user_agent' => request()->header('user-agent', ''),
                'operation_time' => time() * 1000,
                'risk_level' => $data['risk_level'] ?? 1,
                'status' => $data['status'] ?? 1,
                'remark' => $data['remark'] ?? ''
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }



    // ==================== 日志查询方法 ====================

    /**
     * 获取系统登录日志列表
     * @param array $data ['page', 'limit', 'username', 'status', 'start_time', 'end_time', 'order', 'where']
     * @return array
     */
    public function getLoginLogList(array $data): array
    {
        try {
            $page = $data['page'] ?? 1;
            $limit = $data['limit'] ?? 10;

            $whereConditions = $this->loginLogModel->parseWhere($data) ?? [];
            $orderConditions = $this->loginLogModel->parseOrder($data) ?? ['id' => 'desc'];

            // 处理时间范围查询
            if (!empty($data['start_time']) && !empty($data['end_time'])) {
                $whereConditions[] = ['login_time', 'between', [
                    strtotime($data['start_time']) * 1000,
                    strtotime($data['end_time'] . ' 23:59:59') * 1000
                ]];
            }

            $result = $this->loginLogModel
                ->field('id,user_id,username,ip_address,location,device_type,login_time,status,msg')
                ->where($whereConditions)
                ->order($orderConditions)
                ->paginate(['list_rows' => $limit, 'page' => $page]);

            return [
                'success' => true,
                'msg' => '获取成功',
                'data' => $result->toArray() // ThinkPHP分页标准格式
            ];

        } catch (\Exception $e) {
            throw $e;
        }
    }

    // ==================== 私有工具方法 ====================

    // getLocationByIp方法已移除，直接在数据构建时设置默认值

    /**
     * 根据User-Agent判断设备类型
     * @return string
     */
    public function getDeviceType(): string
    {
        $userAgent = request()->header('user-agent', '');

        if (preg_match('/Mobile|Android|iPhone|iPad/', $userAgent)) {
            return preg_match('/iPad/', $userAgent) ? 'tablet' : 'mobile';
        }

        return 'desktop';
    }

    /**
     * 获取登录尝试日志列表
     * @param array $data ['page', 'limit', 'username', 'status', 'ip_address', 'order', 'where']
     * @return array
     */
    public function getLoginAttemptLogList(array $data): array
    {
        try {
            $page = $data['page'] ?? 1;
            $limit = $data['limit'] ?? 10;

            $whereConditions = $this->attemptLogModel->parseWhere($data) ?? [];
            $orderConditions = $this->attemptLogModel->parseOrder($data) ?? ['id' => 'desc'];

            $result = $this->attemptLogModel
                ->field('id,user_id,username,ip_address,device_type,attempt_time,status,reason')
                ->where($whereConditions)
                ->order($orderConditions)
                ->paginate(['list_rows' => $limit, 'page' => $page]);

            return [
                'success' => true,
                'msg' => '获取成功',
                'data' => $result->toArray() // ThinkPHP分页标准格式
            ];

        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * 获取系统操作日志列表
     * @param array $data ['page', 'limit', 'admin_id', 'operation', 'result', 'api_path', 'order', 'where']
     * @return array
     */
    public function getOperationLogList(array $data): array
    {
        try {
            $page = $data['page'] ?? 1;
            $limit = $data['limit'] ?? 10;

            $whereConditions = $this->operationLogModel->parseWhere($data) ?? [];
            $orderConditions = $this->operationLogModel->parseOrder($data) ?? ['id' => 'desc'];
            $result = $this->operationLogModel
                ->with(['admin' => function($query) {
                    $query->field('id,username');
                }])
                ->field('id,admin_id,operation,api_path,http_method,ip,location,result,content,execution_time,create_time')
                ->where($whereConditions)
                ->order($orderConditions)
                ->paginate(['list_rows' => $limit, 'page' => $page]);

            return [
                'success' => true,
                'msg' => '获取成功',
                'data' => $result->toArray() // ThinkPHP分页标准格式
            ];

        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * 获取敏感操作日志列表
     * @param array $data ['page', 'limit', 'user_id', 'operation_type', 'risk_level', 'target_table']
     * @return array
     */
    public function getSensitiveLogList(array $data): array
    {
        try {
            $page = $data['page'] ?? 1;
            $limit = $data['limit'] ?? 10;

            $whereConditions = $this->sensitiveLogModel->parseWhere($data) ?? [];
            $orderConditions = $this->sensitiveLogModel->parseOrder($data) ?? ['id' => 'desc'];

            $result = $this->sensitiveLogModel
                ->with(['admin' => function($query) {
                    $query->field('id,username');
                }])
                ->field('id,user_id,operation_type,operation_desc,target_table,target_id,ip_address,operation_time,risk_level,status,remark')
                ->where($whereConditions)
                ->order($orderConditions)
                ->paginate(['list_rows' => $limit, 'page' => $page]);

            return [
                'success' => true,
                'msg' => '获取成功',
                'data' => $result->toArray() // ThinkPHP分页标准格式
            ];

        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * 获取密码重置日志列表
     * @param array $data ['page', 'limit', 'user_id', 'reset_type', 'operator_id']
     * @return array
     */
    public function getPasswordResetLogList(array $data): array
    {
        try {
            $page = $data['page'] ?? 1;
            $limit = $data['limit'] ?? 10;

            $whereConditions = $this->passwordResetLogModel->parseWhere($data) ?? [];
            $orderConditions = $this->passwordResetLogModel->parseOrder($data) ?? ['id' => 'desc'];

            $result = $this->passwordResetLogModel
                ->with([
                    'user' => function($query) {
                        $query->field('id,username');
                    },
                    'operator' => function($query) {
                        $query->field('id,username');
                    }
                ])
                ->field('id,user_id,reset_type,ip_address,reset_time,status,reason,remark,operator_id')
                ->where($whereConditions)
                ->order($orderConditions)
                ->paginate(['list_rows' => $limit, 'page' => $page]);

            return [
                'success' => true,
                'msg' => '获取成功',
                'data' => $result->toArray() // ThinkPHP分页标准格式
            ];

        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * 获取用户安全日志列表
     * @param array $data ['page', 'limit', 'user_id', 'action_type', 'action_result']
     * @return array
     */
    public function getUserSecurityLogList(array $data): array
    {
        try {
            $page = $data['page'] ?? 1;
            $limit = $data['limit'] ?? 10;

            $whereConditions = $this->securityLogModel->parseWhere($data) ?? [];
            $orderConditions = $this->securityLogModel->parseOrder($data) ?? ['id' => 'desc'];

            $result = $this->securityLogModel
                ->with(['admin' => function($query) {
                    $query->field('id,username');
                }])
                ->field('id,user_id,action_type,action_result,action_ip,action_network_info,action_country,create_time')
                ->where($whereConditions)
                ->order($orderConditions)
                ->paginate(['list_rows' => $limit, 'page' => $page]);

            return [
                'success' => true,
                'msg' => '获取成功',
                'data' => $result->toArray() // ThinkPHP分页标准格式
            ];

        } catch (\Exception $e) {
            throw $e;
        }
    }

    // ==================== 统计分析方法 ====================

    /**
     * 获取日志统计数据
     * @param array $data ['start_date', 'end_date']
     * @return array
     */
    public function getLogStatistics(array $data): array
    {
        try {
            $startTime = !empty($data['start_date']) ? strtotime($data['start_date']) * 1000 : strtotime(date('Y-m-d', strtotime('-7 days'))) * 1000;
            $endTime = !empty($data['end_date']) ? strtotime($data['end_date'] . ' 23:59:59') * 1000 : time() * 1000;

            // 登录日志统计
            $loginStats = $this->loginLogModel
                ->field('status, count(*) as count')
                ->whereBetween('login_time', [$startTime, $endTime])
                ->group('status')
                ->select()
                ->toArray();

            // 操作日志统计
            $operationStats = $this->operationLogModel
                ->field('result, count(*) as count')
                ->whereBetween('create_time', [$startTime, $endTime])
                ->group('result')
                ->select()
                ->toArray();

            // 敏感操作统计
            $sensitiveStats = $this->sensitiveLogModel
                ->field('risk_level, count(*) as count')
                ->whereBetween('operation_time', [$startTime, $endTime])
                ->group('risk_level')
                ->select()
                ->toArray();

            // 每日登录趋势
            $dailyLoginTrend = $this->loginLogModel
                ->field('FROM_UNIXTIME(login_time/1000, "%Y-%m-%d") as date, count(*) as count')
                ->whereBetween('login_time', [$startTime, $endTime])
                ->group('date')
                ->order('date', 'asc')
                ->select()
                ->toArray();

            return [
                'success' => true,
                'msg' => '获取成功',
                'data' => [
                    'login_stats' => $loginStats,
                    'operation_stats' => $operationStats,
                    'sensitive_stats' => $sensitiveStats,
                    'daily_login_trend' => $dailyLoginTrend
                ]
            ];

        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * 清理过期日志
     * @param array $data ['days' => 30] 保留天数
     * @return array
     */
    public function cleanExpiredLogs(array $data): array
    {
        try {
            $days = $data['days'] ?? 30;
            $expireTime = strtotime("-{$days} days") * 1000;

            // 清理各类日志
            $tables = [
                'sys_login_log' => 'login_time',
                'login_attempt_log' => 'attempt_time',
                'sys_operation_logs' => 'create_time',
                'sensitive_operation_log' => 'operation_time',
                'password_reset_log' => 'reset_time',
                'user_security_log' => 'create_time'
            ];

            $cleanedCount = 0;
            $models = [
                'sys_login_log' => $this->loginLogModel,
                'login_attempt_log' => $this->attemptLogModel,
                'sys_operation_logs' => $this->operationLogModel,
                'sensitive_operation_log' => $this->sensitiveLogModel,
                'password_reset_log' => $this->passwordResetLogModel,
                'user_security_log' => $this->securityLogModel
            ];

            foreach ($tables as $table => $timeField) {
                if (isset($models[$table])) {
                    $expiredLogs = $models[$table]->where($timeField, '<', $expireTime)->select();
                    foreach ($expiredLogs as $log) {
                        if ($log->delete()) {
                            $cleanedCount++;
                        }
                    }
                }
            }

            return [
                'success' => true,
                'msg' => "清理完成，共清理 {$cleanedCount} 条过期日志",
                'data' => $cleanedCount
            ];

        } catch (\Exception $e) {
            throw $e;
        }
    }
}
