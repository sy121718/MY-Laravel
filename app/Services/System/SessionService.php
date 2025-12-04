<?php
declare(strict_types=1);

namespace App\Services\System;

use App\Models\System\SysAdminModel;
use App\Models\System\SysAdminSessionsModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 会话管理服务层 - Laravel版本
 */
class SessionService
{
    public function __construct(
        protected SysAdminSessionsModel $sessionModel,
        protected SysAdminModel $adminModel,
    ) {}

    /**
     * 获取会话列表（带分页）
     * 注意：只显示有效会话（status=1），历史登录记录请查看登录日志表
     */
    public function getList(array $data): array
    {
        $whereConditions = $this->sessionModel->parseWhere($data);
        $orderField = $data['sort_field'] ?? 'login_time';
        $orderDirection = $data['sort_order'] ?? 'desc';
        $limit = $data['limit'] ?? 15;

        // 获取会话数据，with预加载在最前面
        // 强制只查询有效会话（status=1）
        $sessions = $this->sessionModel
            ->with(['admin'])
            ->where($whereConditions)
            ->where('status', 1)  // 
            ->orderBy($orderField, $orderDirection)
            ->orderBy('id', 'desc')
            ->paginate($limit);

        return $sessions->toArray();
    }

    /**
     * 根据ID获取会话详情
     */
    public function getInfo(int $id): array
    {
        $id ?: paramError('会话ID不能为空');

        // with预加载在最前面，包含管理员信息
        $session = $this->sessionModel
            ->with(['admin'])
            ->find($id);

        $session ?: paramError('会话不存在');

        return $session->toArray();
    }

    /**
     * 强制下线会话
     */
    public function kickout(array $data): bool
    {
        $sessionId = $data['id'] ?? null;
        $sessionId ?: paramError('会话ID不能为空');

        $session = $this->sessionModel->find($sessionId);
        $session ?: paramError('会话不存在');

        // 检查会话状态
        $session->status == 0 && paramError('会话已失效');

        DB::beginTransaction();

        try {
            // 删除会话记录（物理删除，登录历史已记录在 sys_login_log）
            $session->delete();

            DB::commit();
            return true;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 批量强制下线会话
     */
    public function batchKickout(array $data): int
    {
        $ids = $data['ids'] ?? [];
        empty($ids) && paramError('请选择要下线的会话');

        DB::beginTransaction();

        try {
            // 查询要下线的会话（只查询有效会话）
            $sessions = $this->sessionModel
                ->with(['admin'])
                ->whereIn('id', $ids)
                ->where('status', 1)
                ->get();

            $sessions->isEmpty() && paramError('没有有效的会话可以下线');

            // 批量删除会话（物理删除，登录历史已记录在 sys_login_log）
            $kickedCount = $this->sessionModel
                ->whereIn('id', $ids)
                ->where('status', 1)
                ->delete();

            DB::commit();
            return $kickedCount;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 获取会话统计信息
     */
    public function getStatistics(array $data): array
    {
        $startDate = $data['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
        $endDate = $data['end_date'] ?? date('Y-m-d');

        // 转换时间格式（假设数据库存储的是时间戳）
        $startTime = strtotime($startDate . ' 00:00:00');
        $endTime = strtotime($endDate . ' 23:59:59');

        // 总会话数
        $totalSessions = $this->sessionModel
            ->whereBetween('login_time', [$startTime, $endTime])
            ->count();

        // 活跃会话数
        $activeSessions = $this->sessionModel
            ->whereBetween('login_time', [$startTime, $endTime])
            ->where('status', 1)
            ->where('expires_at', '>', time())
            ->count();

        // 按设备类型统计
        $deviceStats = $this->sessionModel
            ->whereBetween('login_time', [$startTime, $endTime])
            ->select('device_type', DB::raw('COUNT(*) as count'))
            ->groupBy('device_type')
            ->get()
            ->toArray();

        // 按日期统计登录数
        $dailyStats = $this->sessionModel
            ->whereBetween('login_time', [$startTime, $endTime])
            ->select(DB::raw('DATE(FROM_UNIXTIME(login_time)) as date'), DB::raw('COUNT(*) as count'))
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get()
            ->toArray();

        return [
            'total_sessions' => $totalSessions,
            'active_sessions' => $activeSessions,
            'expired_sessions' => $totalSessions - $activeSessions,
            'device_stats' => $deviceStats,
            'daily_stats' => $dailyStats,
            'date_range' => [
                'start_date' => $startDate,
                'end_date' => $endDate
            ]
        ];
    }

    /**
     * 清理过期会话
     */
    public function cleanExpired(array $data): int
    {
        $currentTime = time();

        // 查询过期会话数量
        $expiredCount = $this->sessionModel
            ->where('expires_at', '<', $currentTime)
            ->where('status', 1)
            ->count();

        if ($expiredCount === 0) {
            return 0;
        }

        DB::beginTransaction();

        try {
            // 批量更新过期会话状态
            $cleanedCount = $this->sessionModel
                ->where('expires_at', '<', $currentTime)
                ->where('status', 1)
                ->update(['status' => 0]);

            DB::commit();
            return $cleanedCount;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 获取管理员活跃会话
     */
    public function getAdminSessions(array $data): array
    {
        $adminId = $data['admin_id'] ?? null;
        $adminId ?: paramError('管理员ID不能为空');

        $sessions = $this->sessionModel
            ->where('admin_id', $adminId)
            ->where('status', 1)
            ->where('expires_at', '>', time())
            ->orderBy('login_time', 'desc')
            ->get();

        return $sessions->toArray();
    }

    /**
     * 创建用户会话记录
     */
    public function createSession(int $adminId, string $token, string $userAgent = null, string $ip = null): array
    {
        try {
            $userAgent = $userAgent ?: request()->userAgent();
            $ip = $ip ?: request()->ip();
            $deviceType = $this->getDeviceType($userAgent);
            $deviceInfo = $this->getDeviceInfo($userAgent);
            $loginTime = time() * 1000; // 转换为毫秒时间戳
            $expiresAt = $loginTime + (7200 * 1000); // 2小时后过期，毫秒时间戳

            Log::info('准备创建会话记录', [
                'admin_id' => $adminId,
                'device_type' => $deviceType,
                'device_info' => $deviceInfo,
                'login_ip' => $ip,
                'login_time' => date('Y-m-d H:i:s', $loginTime / 1000),
                'expires_at' => date('Y-m-d H:i:s', $expiresAt / 1000),
                'token_prefix' => substr($token, 0, 20) . '...'
            ]);

            // 检查是否已存在相同token的会话
            $existingSession = $this->sessionModel
                ->where('jwt_token', $token)
                ->first();

            if ($existingSession) {
                Log::warning('发现重复Token的会话', [
                    'admin_id' => $adminId,
                    'existing_session_id' => $existingSession->id,
                    'existing_admin_id' => $existingSession->admin_id,
                    'token_prefix' => substr($token, 0, 20) . '...'
                ]);
            }

            // 检查该用户同设备类型的活跃会话
            $sameDeviceSessions = $this->sessionModel
                ->where('admin_id', $adminId)
                ->where('device_type', $deviceType)
                ->where('status', 1)
                ->where('expires_at', '>', time() * 1000)
                ->get();

            Log::info('同设备类型活跃会话检查', [
                'admin_id' => $adminId,
                'device_type' => $deviceType,
                'same_device_active_sessions' => $sameDeviceSessions->count(),
                'sessions_detail' => $sameDeviceSessions->map(function($session) {
                    $loginTime = is_numeric($session->login_time)
                        ? date('Y-m-d H:i:s', $session->login_time / 1000)
                        : $session->login_time;
                    $expiresAt = is_numeric($session->expires_at)
                        ? date('Y-m-d H:i:s', $session->expires_at / 1000)
                        : $session->expires_at;

                    return [
                        'id' => $session->id,
                        'login_time' => $loginTime,
                        'expires_at' => $expiresAt,
                        'status' => $session->status
                    ];
                })->toArray()
            ]);

            $session = $this->sessionModel->create([
                'admin_id' => $adminId,
                'device_type' => $deviceType,
                'device_info' => $deviceInfo,
                'jwt_token' => $token,
                'login_ip' => $ip,
                'login_time' => $loginTime,
                'last_active_time' => $loginTime,
                'expires_at' => $expiresAt,
                'status' => 1
            ]);

            Log::info('会话记录创建成功', [
                'session_id' => $session->id,
                'admin_id' => $adminId,
                'device_type' => $deviceType,
                'login_ip' => $ip,
                'expires_at' => date('Y-m-d H:i:s', $expiresAt / 1000)
            ]);

            return $session->toArray();

        } catch (\Exception $e) {
            Log::error('创建会话记录失败', [
                'admin_id' => $adminId,
                'device_type' => $deviceType ?? 'unknown',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * 根据User-Agent判断设备类型
     */
    private function getDeviceType(string $userAgent): string
    {
        $userAgent = strtolower($userAgent);

        if (str_contains($userAgent, 'mobile') ||
            str_contains($userAgent, 'android') ||
            str_contains($userAgent, 'iphone')) {
            return 'mobile';
        }

        if (strpos($userAgent, 'tablet') !== false ||
            strpos($userAgent, 'ipad') !== false) {
            return 'tablet';
        }

        return 'desktop';
    }

    /**
     * 获取设备信息
     */
    private function getDeviceInfo(string $userAgent): string
    {
        $userAgent = strtolower($userAgent);

        if (strpos($userAgent, 'chrome') !== false) {
            return 'Chrome浏览器';
        } elseif (strpos($userAgent, 'firefox') !== false) {
            return 'Firefox浏览器';
        } elseif (strpos($userAgent, 'safari') !== false) {
            return 'Safari浏览器';
        } elseif (strpos($userAgent, 'edge') !== false) {
            return 'Edge浏览器';
        } elseif (strpos($userAgent, 'iphone') !== false) {
            return 'iPhone';
        } elseif (strpos($userAgent, 'ipad') !== false) {
            return 'iPad';
        } elseif (strpos($userAgent, 'android') !== false) {
            return 'Android设备';
        }

        return '未知设备';
    }

   public function getId(string $token){

       $this->sessionModel
           ->with([''])
           ->where('jwt_token', $token)
           ->where('status', 1)
           ->where('expires_at', '>', time() * 1000)
           ->first();

   }

}
