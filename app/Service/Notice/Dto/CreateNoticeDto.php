<?php
declare(strict_types=1);

namespace App\Service\Notice\Dto;

use App\common\Dto\BaseDto;

/**
 * 创建通知 DTO
 *
 * 用于创建通知时的数据传输
 * 自动处理 snake_case ↔ camelCase 字段转换
 */
class CreateNoticeDto extends BaseDto
{
    /**
     * 前端字段名 => 数据库字段名 映射
     *
     * @var array<string, string>
     */
    protected static array $fields = [
        'title' => 'title',
        'content' => 'content',
        'notice_type' => 'notice_type',
        'is_top' => 'is_top',
        'is_popup' => 'is_popup',
        'publish_time' => 'publish_time',
        'expire_time' => 'expire_time',
        'status' => 'status',
        'create_by' => 'create_by',
    ];

    /**
     * @param string $title 标题
     * @param string|null $content 内容
     * @param int $noticeType 类型：1=系统通知，2=公告，3=消息，4=警告
     * @param int $isTop 是否置顶：1=是，0=否
     * @param int $isPopup 是否弹窗提醒：1=是，0=否
     * @param string|null $publishTime 发布时间
     * @param string|null $expireTime 过期时间
     * @param int $status 状态：0=草稿，1=已发布，2=已撤回
     * @param int|null $createBy 创建人ID
     */
    public function __construct(
        public readonly string $title,
        public readonly ?string $content = null,
        public readonly int $noticeType = 1,
        public readonly int $isTop = 0,
        public readonly int $isPopup = 0,
        public readonly ?string $publishTime = null,
        public readonly ?string $expireTime = null,
        public readonly int $status = 0,
        public readonly ?int $createBy = null
    ) {}
}
