<?php
declare(strict_types=1);

namespace App\Services\System\demo\DTO;

/**
 * 批量删除结果数据传输对象
 */
class BatchDeleteResultDTO
{
    public function __construct(
        public readonly int $totalCount,
        public readonly int $deletedCount,
        public readonly array $deletedItems,
        public readonly array $errors
    ) {}

    /**
     * 是否有错误
     */
    public function hasErrors(): bool
    {
        return !empty($this->errors);
    }

    /**
     * 是否完全成功
     */
    public function isFullySuccessful(): bool
    {
        return $this->deletedCount === $this->totalCount && !$this->hasErrors();
    }

    /**
     * 成功率
     */
    public function getSuccessRate(): float
    {
        if ($this->totalCount === 0) {
            return 0.0;
        }

        return round(($this->deletedCount / $this->totalCount) * 100, 2);
    }

    /**
     * 转换为数组
     */
    public function toArray(): array
    {
        return [
            'deleted_count' => $this->deletedCount,
            'total_count' => $this->totalCount,
        ];
    }
}