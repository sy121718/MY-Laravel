<?php
declare(strict_types=1);

namespace App\Service\Admin\Profile\Dto;

use App\common\Dto\BaseDto;

/**
 * 修改密码 DTO
 *
 * 用于管理员修改密码时的数据传输
 * 严格模式：必须明确定义所有字段映射关系
 */
class ChangePasswordDto extends BaseDto
{
    /**
     * 字段映射：前端字段 → 数据库字段
     *
     * @var array<string, string>
     */
    protected static array $fields = [
        'id' => 'id',
        'old_password' => 'password',   // 旧密码对应数据库 password 字段（用于验证）
        'new_password' => 'password',   // 新密码对应数据库 password 字段（用于更新）
        'confirm_password' => 'password', // 确认密码对应数据库 password 字段（用于验证）
    ];

    /**
     * @param int $id 管理员ID
     * @param string $oldPassword 旧密码
     * @param string $newPassword 新密码
     * @param string|null $confirmPassword 确认新密码
     */
    public function __construct(
        public readonly int $id,
        public readonly string $oldPassword,
        public readonly string $newPassword,
        public readonly ?string $confirmPassword = null
    ) {}

    /**
     * 验证新密码和确认密码是否一致
     *
     * @return bool
     */
    public function isPasswordConfirmed(): bool
    {
        return $this->confirmPassword === null || $this->newPassword === $this->confirmPassword;
    }
}
