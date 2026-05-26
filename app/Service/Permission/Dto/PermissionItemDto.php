<?php
declare(strict_types=1);

namespace App\Service\Permission\Dto;

use App\common\Dto\BaseDto;

/**
 * 权限项 DTO（用于批量操作）
 *
 * 单个权限项的数据传输对象
 * 自动处理 snake_case ↔ camelCase 字段转换
 */
class PermissionItemDto extends BaseDto
{
    /**
     * 前端字段名 => 数据库字段名 映射
     *
     * @var array<string, string>
     */
    protected static array $fields = [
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
     * @param string $permCode 权限标识（如：user:add）
     * @param string $permName 权限名称（如：用户新增）
     * @param int|null $parentId 父权限ID（0为顶级权限）
     * @param string|null $apiPath 对应的API路径
     * @param string|null $httpMethod HTTP请求方式（GET/POST/PUT/DELETE）
     * @param string|null $controllerMethod 控制器方法
     * @param int $isPublic 是否公开接口：0=需要认证，1=公开访问
     * @param int $status 状态：1=启用，0=禁用
     * @param string|null $remark 权限描述
     */
    public function __construct(
        public readonly string $permCode,
        public readonly string $permName,
        public readonly ?int $parentId = null,
        public readonly ?string $apiPath = null,
        public readonly ?string $httpMethod = null,
        public readonly ?string $controllerMethod = null,
        public readonly int $isPublic = 0,
        public readonly int $status = 1,
        public readonly ?string $remark = null
    ) {}
}
