<?php
declare(strict_types=1);

namespace App\Service\Permission\Dto;

use App\common\Dto\BaseDto;

/**
 * 批量更新权限 DTO
 *
 * 用于批量更新权限字典时的数据传输
 * 自动处理 snake_case ↔ camelCase 字段转换
 */
class UpdatePermissionItemDto extends BaseDto
{
    /**
     * 前端字段名 => 数据库字段名 映射
     *
     * @var array<string, string>
     */
    protected static array $fields = [
        'id' => 'id',
        'perm_code' => 'perm_code',
        'perm_name' => 'perm_name',
        'parent_id' => 'parent_id',
        'api_path' => 'api_path',
        'http_method' => 'http_method',
        'controller_method' => 'controller_method',
        'is_public' => 'is_public',
        'status' => 'status',
        'remark' => 'remark',
    ];

    /**
     * @param int $id 权限ID
     * @param string|null $permCode 权限标识
     * @param string|null $permName 权限名称
     * @param int|null $parentId 父权限ID
     * @param string|null $apiPath 对应的API路径
     * @param string|null $httpMethod HTTP请求方式
     * @param string|null $controllerMethod 控制器方法
     * @param int|null $isPublic 是否公开接口
     * @param int|null $status 状态
     * @param string|null $remark 权限描述
     */
    public function __construct(
        public readonly int $id,
        public readonly ?string $permCode = null,
        public readonly ?string $permName = null,
        public readonly ?int $parentId = null,
        public readonly ?string $apiPath = null,
        public readonly ?string $httpMethod = null,
        public readonly ?string $controllerMethod = null,
        public readonly ?int $isPublic = null,
        public readonly ?int $status = null,
        public readonly ?string $remark = null
    ) {}
}

/**
 * 批量更新权限 DTO
 */
class BatchUpdatePermissionDto extends BaseDto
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
     * @param array<UpdatePermissionItemDto> $items 权限项数组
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
            $items[] = UpdatePermissionItemDto::fromArray($item);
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
}
