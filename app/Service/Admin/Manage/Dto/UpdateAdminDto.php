<?php
declare(strict_types=1);

namespace App\Service\Admin\Manage\Dto;

use App\common\Dto\BaseDto;

/**
 * 更新管理员 DTO
 *
 * 用于更新管理员账号时的数据传输
 * 严格模式：必须明确定义所有字段映射关系
 */
class UpdateAdminDto extends BaseDto
{
    /**
     * 字段映射：前端字段 → 数据库字段
     *
     * @var array<string, string>
     */
    protected static array $fields = [
        'id' => 'id',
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
     * @param int $id 管理员ID
     * @param string|null $username 用户名
     * @param string|null $password 密码（不更新则传null）
     * @param string|null $nickname 昵称
     * @param string|null $email 邮箱
     * @param string|null $mobile 手机号
     * @param string|null $name 真实姓名
     * @param string|null $avatar 头像URL
     * @param array<int>|null $roleIds 角色ID数组（空数组=不修改，null=清空角色）
     * @param int|null $status 状态：1=启用，2=禁用，3=密码错误封禁
     */
    public function __construct(
        public readonly int $id,
        public readonly ?string $username = null,
        public readonly ?string $password = null,
        public readonly ?string $nickname = null,
        public readonly ?string $email = null,
        public readonly ?string $mobile = null,
        public readonly ?string $name = null,
        public readonly ?string $avatar = null,
        public readonly ?array $roleIds = null,
        public readonly ?int $status = null
    ) {}

    /**
     * 检查是否需要更新密码
     *
     * @return bool
     */
    public function shouldUpdatePassword(): bool
    {
        return $this->password !== null && $this->password !== '';
    }

    /**
     * 检查是否需要更新角色
     *
     * @return bool
     */
    public function shouldUpdateRoles(): bool
    {
        return $this->roleIds !== null;
    }
}
