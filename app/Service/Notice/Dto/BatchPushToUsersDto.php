<?php
declare(strict_types=1);

namespace App\Service\Notice\Dto;

use App\common\Dto\BaseDto;

/**
 * 批量推送通知给用户 DTO
 *
 * 用于批量推送通知给指定用户
 */
class BatchPushToUsersDto extends BaseDto
{
    /**
     * @param int $noticeId 通知ID
     * @param array<int> $userIds 用户ID数组
     */
    public function __construct(
        public readonly int $noticeId,
        public readonly array $userIds = []
    ) {}

    /**
     * @inheritDoc
     */
    public static function fromArray(array $data): static
    {
        return new self(
            noticeId: $data['notice_id'] ?? $data['id'],
            userIds: $data['user_ids'] ?? []
        );
    }

    /**
     * 获取用户数量
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->userIds);
    }

    /**
     * 检查是否为空
     *
     * @return bool
     */
    public function isEmpty(): bool
    {
        return empty($this->userIds);
    }
}
