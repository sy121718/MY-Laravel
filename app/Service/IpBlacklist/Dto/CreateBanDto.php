<?php
declare(strict_types=1);

namespace App\Service\IpBlacklist\Dto;

use App\common\Dto\BaseDto;

/**
 * 创建 IP 拉黑 DTO
 *
 * 用于手动或自动拉黑 IP
 */
class CreateBanDto extends BaseDto
{
    /**
     * 前端字段名 => 数据库字段名 映射
     *
     * @var array<string, string>
     */
    protected static array $fields = [
        'id' => 'id',
        'ip_address' => 'ip_address',
        'error_type' => 'error_type',
        'ban_reason' => 'ban_reason',
        'ban_duration' => 'ban_duration',
        'banned_at' => 'banned_at',
        'banned_until' => 'banned_until',
        'ban_count' => 'ban_count',
        'operator_id' => 'operator_id',
        'status' => 'status',
        'remark' => 'remark',
    ];

    /**
     * @param string $ipAddress IP 地址
     * @param string $errorType 错误类型
     * @param string|null $banReason 拉黑原因
     * @param int|null $banDuration 拉黑时长（分钟），默认 30
     * @param int|null $operatorId 操作人ID
     * @param string|null $remark 备注
     */
    public function __construct(
        public readonly string $ipAddress,
        public readonly string $errorType = 'other',
        public readonly ?string $banReason = null,
        public readonly int $banDuration = 30,
        public readonly ?int $operatorId = null,
        public readonly ?string $remark = null,
    ) {
        // 默认值已在构造函数参数中设置
    }
}
