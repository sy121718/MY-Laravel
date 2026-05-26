<?php
declare(strict_types=1);

namespace App\Service\IpBlacklist\Dto;

use App\common\Dto\BaseDto;

/**
 * IP 拉黑列表查询 DTO
 *
 * 用于查询拉黑记录列表
 */
class QueryListDto extends BaseDto
{
    /**
     * 前端字段名 => 数据库字段名 映射
     *
     * @var array<string, string>
     */
    protected static array $fields = [
        'id' => 'id',
        'page' => 'page',
        'limit' => 'limit',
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
        'start_date' => 'start_date',
        'end_date' => 'end_date',
    ];

    /**
     * @param int $page 页码
     * @param int $limit 每页数量
     * @param string|null $ipAddress IP 地址（模糊查询）
     * @param string|null $errorType 错误类型
     * @param int|null $status 状态
     * @param string|null $startDate 开始日期
     * @param string|null $endDate 结束日期
     */
    public function __construct(
        public readonly int $page = 1,
        public readonly int $limit = 20,
        public readonly ?string $ipAddress = null,
        public readonly ?string $errorType = null,
        public readonly ?int $status = null,
        public readonly ?string $startDate = null,
        public readonly ?string $endDate = null,
    ) {}
}
