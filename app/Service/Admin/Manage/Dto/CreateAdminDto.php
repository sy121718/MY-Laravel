<?php
declare(strict_types=1);

namespace App\Service\Admin\Manage\Dto;

use App\common\Dto\BaseDto;

/**
 * 创建管理员 DTO
 *
 * 用于创建管理员账号时的数据传输
 * 严格模式：必须明确定义所有字段映射关系
 */
class CreateAdminDto extends BaseDto
{
    /**
     * 字段映射：前端字段 → 数据库字段
     *
     * @var array<string, string>
     */
    protected static array $fields = [
        'username' => 'username',
        'password' => 'password',
        'nickname' => 'nickname',
        'email' => 'email',
        'mobile' => 'phone',       // 前端 mobile → 数据库 phone
        'name' => 'name',
        'avatar' => 'avatar',
        'role_ids' => 'role_ids',  // 仅用于逻辑处理
        'status' => 'status',
    ];

    /**
     * @param string $username 用户名（必填，唯一）
     * @param string $password 密码（必填）
     * @param string|null $nickname 昵称
     * @param string|null $email 邮箱
     * @param string|null $mobile 手机号
     * @param string|null $name 真实姓名
     * @param string|null $avatar 头像URL
     * @param array<int> $roleIds 角色ID数组
     * @param int $status 状态：1=启用，2=禁用，3=密码错误封禁
     */
    public function __construct(
        public readonly string $username,
        public readonly string $password,
        public readonly ?string $nickname = null,
        public readonly ?string $email = null,
        public readonly ?string $mobile = null,
        public readonly ?string $name = null,
        public readonly ?string $avatar = null,
        public readonly array $roleIds = [],
        public readonly int $status = 1
    ) {}

    /**
     * 检查是否分配了角色
     *
     * @return bool
     */
    public function hasRoles(): bool
    {
        return !empty($this->roleIds);
    }

    /**
     * 获取角色数量
     *
     * @return int
     */
    public function getRoleCount(): int
    {
        return count($this->roleIds);
    }
}
