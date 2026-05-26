<?php
declare(strict_types=1);

namespace App\Service\Notice\Dto;

use App\common\Dto\BaseDto;

/**
 * 设置通知目标 DTO
 *
 * 用于设置通知接收目标时的数据传输
 */
class SetTargetsDto extends BaseDto
{
    /**
     * @param int $noticeId 通知ID
     * @param int $targetType 目标类型：1=全部用户，2=指定角色，3=指定部门，4=指定用户
     * @param array<int> $targetIds 目标ID数组
     */
    public function __construct(
        public readonly int $noticeId,
        public readonly int $targetType,
        public readonly array $targetIds = []
    ) {}

    /**
     * @inheritDoc
     */
    public static function fromArray(array $data): static
    {
        return new self(
            noticeId: $data['notice_id'] ?? $data['id'],
            targetType: $data['target_type'],
            targetIds: $data['target_ids'] ?? []
        );
    }

    /**
     * 检查是否为全部用户
     *
     * @return bool
     */
    public function isAllUsers(): bool
    {
        return $this->targetType === 1;
    }

    /**
     * 检查是否为指定目标
     *
     * @return bool
     */
    public function isSpecificTargets(): bool
    {
        return in_array($this->targetType, [2, 3, 4], true);
    }

    /**
     * 获取目标数量
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->targetIds);
    }
}
