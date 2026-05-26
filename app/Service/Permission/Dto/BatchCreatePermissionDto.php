<?php
declare(strict_types=1);

namespace App\Service\Permission\Dto;

use App\common\Dto\BaseDto;

/**
 * 批量创建权限 DTO
 *
 * 用于批量创建权限字典时的数据传输
 * 展示嵌套 DTO 的使用方式
 * 自动处理 snake_case ↔ camelCase 字段转换
 */
class BatchCreatePermissionDto extends BaseDto
{
    /**
     * 前端字段名 => 数据库字段名 映射
     *
     * @var array<string, string>
     */
    protected static array $fields = [
        'items' => 'items',
    ];

    /**
     * @param array<PermissionItemDto> $items 权限项数组
     */
    public function __construct(
        public readonly array $items
    ) {}

    /**
     * @inheritDoc
     */
    public static function fromArray(array $data): static
    {
        $items = [];

        foreach ($data['items'] ?? [] as $item) {
            $items[] = PermissionItemDto::fromArray($item);
        }

        return new self(items: $items);
    }

    /**
     * 获取权限项数量
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->items);
    }

    /**
     * 检查是否为空
     *
     * @return bool
     */
    public function isEmpty(): bool
    {
        return empty($this->items);
    }
}
