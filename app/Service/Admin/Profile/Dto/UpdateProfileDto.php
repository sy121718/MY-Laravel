<?php
declare(strict_types=1);

namespace App\Service\Admin\Profile\Dto;

use App\common\Dto\BaseDto;

/**
 * 更新个人信息 DTO
 *
 * 用于管理员更新个人资料时的数据传输
 * 严格模式：必须明确定义所有字段映射关系
 */
class UpdateProfileDto extends BaseDto
{
    /**
     * 字段映射：前端字段 → 数据库字段
     *
     * @var array<string, string>
     */
    protected static array $fields = [
        'id' => 'id',
        'username' => 'username',
        'nickname' => 'nickname',
        'name' => 'name',
        'email' => 'email',
        'mobile' => 'phone',       // 前端 mobile → 数据库 phone
        'avatar' => 'avatar',
        // 移除敏感字段防止权限提升
        // 'status' => 'status',        // 删除 - 用户不能通过个人信息修改状态
        // 'is_admin' => 'is_admin',    // 删除 - 用户不能通过个人信息提升为超管
        'remark' => 'remark',
    ];

    /**
     * @param int $id 管理员ID
     * @param string|null $nickname 昵称
     * @param string|null $name 真实姓名
     * @param string|null $email 邮箱
     * @param string|null $mobile 手机号
     * @param string|null $avatar 头像URL
     * @param string|null $remark 备注
     */
    public function __construct(
        public readonly int $id,
        public readonly ?string $nickname = null,
        public readonly ?string $name = null,
        public readonly ?string $email = null,
        public readonly ?string $mobile = null,
        public readonly ?string $avatar = null,
        public readonly ?string $remark = null
    ) {}
}
