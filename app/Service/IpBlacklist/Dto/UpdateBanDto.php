<?php
declare(strict_types=1);

namespace App\Service\IpBlacklist\Dto;

use App\common\Dto\BaseDto;

/**
 * 更新 IP 拉黑 DTO
 *
 * 用于更新拉黑记录（如延长/缩短拉黑时长、解除拉黑等）
 */
class UpdateBanDto extends BaseDto
{
    /**
     * 前端字段名 => 数据库字段名 映射
     *
     * @var array<string, string>
     */
    protected static array $fields = [
        'id' => 'id',
        'ban_duration' => 'ban_duration',
        'banned_until' => 'banned_until',
        'status' => 'status',
        'remark' => 'remark',
    ];

    /**
     * @param int $id 拉黑记录ID
     * @param int|null $banDuration 新的拉黑时长（分钟）
     * @param string|null $bannedUntil 拉黑到期时间
     * @param int|null $status 状态：0=已失效，1=生效中，2=手动解除
     * @param string|null $remark 备注
     */
    public function __construct(
        public readonly int $id,
        public readonly ?int $banDuration = null,
        public readonly ?string $bannedUntil = null,
        public readonly ?int $status = null,
        public readonly ?string $remark = null,
    ) {}
}
