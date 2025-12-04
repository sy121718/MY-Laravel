<?php
declare(strict_types=1);

namespace App\Services\System\demo\DTO;

/**
 * 菜单树状结构数据传输对象
 */
class MenuTreeDTO
{
    public function __construct(
        public readonly int $total,
        public readonly array $items,
        public readonly array $params,
        public readonly ?string $message = null
    ) {}

    /**
     * 转换为数组
     */
    public function toArray(): array
    {
        return [
            'total' => $this->total,
            'items' => $this->items,
            'params' => $this->params,
            'message' => $this->message
        ];
    }

    }