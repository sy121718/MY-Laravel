<?php
declare(strict_types=1);

namespace App\Service\Ops\Session;

use App\Models\Admin\SysAdminSessionsModel;
use Illuminate\Support\Str;

/**
 * 创建会话
 *
 * 负责创建管理员登录会话记录，包括：
 * - JWT Token 存储
 * - 设备信息识别（设备类型、操作系统、浏览器）
 * - IP 地址和 User-Agent 记录
 * - 会话过期时间计算
 *
 * @package App\Service\Ops\Session
 */
class CreateSession
{
    public function __construct(
        protected SysAdminSessionsModel $sessionModel
    ) {}

    /**
     * 创建管理员登录会话
     *
     * @param array $data 会话数据，包含：
     *                    - admin_id: 管理员ID
     *                    - token: JWT Token
     *                    - user_agent: User-Agent 字符串（可选）
     *                    - ip: IP 地址（可选）
     * @return bool 创建成功返回 true
     */
    public function handle(array $data)
    {
        $adminId = $data['admin_id'];
        $token = $data['token'];
        $userAgent = $data['user_agent'] ?? '';
        $ip = $data['ip'] ?? '';

        // Parse token to get expiration?
        // Or accept expires_at
        // Usually JWT expiration is set in config.
        // Assuming default TTL 60 mins.
        $ttl = auth('admin')->factory()->getTTL() * 60;
        $expiredAt = time() + $ttl;

        $deviceType = $this->getDeviceType($userAgent);
        $os = $this->getOS($userAgent);
        $browser = $this->getBrowser($userAgent);

        $this->sessionModel->create([
            'id' => Str::uuid()->toString(), // if using uuid
            // or if id is auto increment int, omit it.
            // AdminService used createSession.

            'user_id' => $adminId,
            'token' => $token, // maybe hash it? usually stored as is or last part to invalidate.
            // Storing full token allows checking if token matches session.
            'ip' => $ip,
            'user_agent' => $userAgent,
            'device_type' => $deviceType,
            'os' => $os,
            'browser' => $browser,
            'status' => 1,
            'last_activity' => time(),
            'expired_at' => $expiredAt
        ]);

        return true;
    }

    protected function getDeviceType(?string $userAgent): string
    {
        if (empty($userAgent)) return 'unknown';
        if (preg_match('/(iPhone|iPad|Android)/i', $userAgent)) {
            return 'mobile';
        }
        return 'pc';
    }

    protected function getOS(?string $userAgent): string
    {
        if (empty($userAgent)) return 'unknown';
        if (strpos($userAgent, 'Windows') !== false) return 'Windows';
        if (strpos($userAgent, 'Mac OS') !== false) return 'Mac OS';
        if (strpos($userAgent, 'Android') !== false) return 'Android';
        if (strpos($userAgent, 'iOS') !== false) return 'iOS';
        if (strpos($userAgent, 'Linux') !== false) return 'Linux';
        return 'unknown';
    }

    protected function getBrowser(?string $userAgent): string
    {
        if (empty($userAgent)) return 'unknown';
        if (strpos($userAgent, 'Chrome') !== false) return 'Chrome';
        if (strpos($userAgent, 'Firefox') !== false) return 'Firefox';
        if (strpos($userAgent, 'Safari') !== false) return 'Safari';
        if (strpos($userAgent, 'Edge') !== false) return 'Edge';
        return 'Other';
    }
}
