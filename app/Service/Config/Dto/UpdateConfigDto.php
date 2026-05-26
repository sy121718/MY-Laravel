<?php
declare(strict_types=1);

namespace App\Service\Config\Dto;

use App\common\Dto\BaseDto;

/**
 * 更新系统配置 DTO
 *
 * 用于更新系统配置时的数据传输
 * 自动处理 snake_case ↔ camelCase 字段转换
 */
class UpdateConfigDto extends BaseDto
{
    /**
     * 前端字段名 => 数据库字段名 映射
     *
     * @var array<string, string>
     */
    protected static array $fields = [
        'id' => 'id',
        'group_key' => 'group_key',
        'group_name' => 'group_name',
        'config_data' => 'config_data',
        'remark' => 'remark',
        'status' => 'status',
    ];

    /**
     * @param int $id 配置ID
     * @param string|null $groupKey 配置分组键名
     * @param string|null $groupName 配置分组名称
     * @param array<string, mixed> $configData 配置数据（JSON格式）
     * @param string|null $remark 备注说明
     * @param int|null $status 状态：1=启用，0=禁用
     */
    public function __construct(
        public readonly int $id,
        public readonly ?string $groupKey = null,
        public readonly ?string $groupName = null,
        public readonly array $configData = [],
        public readonly ?string $remark = null,
        public readonly ?int $status = null
    ) {}
}
