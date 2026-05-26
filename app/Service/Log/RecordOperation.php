<?php
declare(strict_types=1);

namespace App\Service\Log;

use App\Models\Log\SysOperationLogsModel;
use Illuminate\Support\Facades\DB;

/**
 * 记录操作日志
 *
 * 通用的操作日志记录服务
 * 可在任何业务模块中调用
 */
class RecordOperation
{
    public function __construct(
        protected SysOperationLogsModel $logModel
    ) {}

    /**
     * 记录操作日志
     *
     * @param array $data 日志数据
     * @return int 返回日志记录ID
     */
    public function handle(array $data): int
    {
        $logData = [
            'admin_id' => $data['admin_id'] ?? currentUser('id') ?? 0,
            'menu_id' => $data['menu_id'] ?? null,
            'perm_dict_id' => $data['perm_dict_id'] ?? null,
            'service_method' => $data['service_method'] ?? null,
            'operation' => $data['operation'] ?? '未知操作',
            'api_path' => $data['api_path'] ?? request()?->path(),
            'http_method' => $data['http_method'] ?? request()?->method(),
            'request_data' => $data['request_data'] ?? null,
            'response_data' => $data['response_data'] ?? null,
            'ip' => $data['ip'] ?? $this->getClientIp(),
            'location' => $data['location'] ?? null,
            'user_agent' => $data['user_agent'] ?? request()?->userAgent() ?? null,
            'result' => $data['result'] ?? 1, // 1=成功，0=失败
            'content' => $data['content'] ?? null,
            'execution_time' => $data['execution_time'] ?? null,
            'create_by' => $data['create_by'] ?? currentUser('id') ?? null,
            'create_time' => now(),
        ];

        // JSON 字段需要编码
        if (is_array($logData['request_data'])) {
            $logData['request_data'] = json_encode($logData['request_data'], JSON_UNESCAPED_UNICODE);
        }
        if (is_array($logData['response_data'])) {
            $logData['response_data'] = json_encode($logData['response_data'], JSON_UNESCAPED_UNICODE);
        }

        $log = $this->logModel->create($logData);
        return $log->id;
    }

    /**
     * 记录成功操作（静态方法，便于快速调用）
     *
     * @param string $operation 操作名称
     * @param array $requestData 请求数据
     * @param array $responseData 响应数据
     * @return int 日志记录ID
     */
    public static function success(
        string $operation,
        array $requestData = [],
        array $responseData = []
    ): int {
        $action = app(self::class);
        return $action->handle([
            'operation' => $operation,
            'request_data' => $requestData,
            'response_data' => $responseData,
            'result' => 1,
        ]);
    }

    /**
     * 记录失败操作（静态方法，便于快速调用）
     *
     * @param string $operation 操作名称
     * @param string|null $content 失败原因
     * @param array $requestData 请求数据
     * @return int 日志记录ID
     */
    public static function failure(
        string $operation,
        ?string $content = null,
        array $requestData = []
    ): int {
        $action = app(self::class);
        return $action->handle([
            'operation' => $operation,
            'content' => $content,
            'request_data' => $requestData,
            'result' => 0,
        ]);
    }

    /**
     * 获取客户端真实 IP
     */
    private function getClientIp(): string
    {
        $request = request();
        if (!$request) {
            return '0.0.0.0';
        }

        $xForwardedFor = $request->header('x-forwarded-for');
        if ($xForwardedFor) {
            $ips = explode(',', $xForwardedFor);
            return trim($ips[0]);
        }

        return $request->ip() ?? '0.0.0.0';
    }
}
