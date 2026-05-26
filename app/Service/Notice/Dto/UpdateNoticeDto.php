<?php
declare(strict_types=1);

namespace App\Service\Notice\Dto;

use App\common\Dto\BaseDto;

/**
 * 更新通知 DTO
 *
 * 用于更新通知时的数据传输
 * 自动处理 snake_case ↔ camelCase 字段转换
 */
class UpdateNoticeDto extends BaseDto
{
    /**
     * @param int $id 通知ID
     * @param string|null $title 标题
     * @param string|null $content 内容
     * @param int|null $noticeType 类型：1=系统通知，2=公告，3=消息，4=警告
     * @param int|null $isTop 是否置顶：1=是，0=否
     * @param int|null $isPopup 是否弹窗提醒：1=是，0=否
     * @param string|null $publishTime 发布时间
     * @param string|null|int $expireTime 过期时间（支持时间戳或日期格式）
     * @param int|null $status 状态：0=草稿，1=已发布，2=已撤回
     */
    public function __construct(
        public readonly int $id,
        public readonly ?string $title = null,
        public readonly ?string $content = null,
        public readonly ?int $noticeType = null,
        public readonly ?int $isTop = null,
        public readonly ?int $isPopup = null,
        public readonly ?string $publishTime = null,
        public readonly mixed $expireTime = null,
        public readonly ?int $status = null
    ) {}

    /**
     * 转换为数组（用于数据库更新）
     *
     * @return array
     */
    public function toUpdateArray(): array
    {
        $data = [];

        if ($this->title !== null) {
            $data['title'] = $this->title;
        }

        if ($this->content !== null) {
            $data['content'] = $this->content;
        }

        if ($this->noticeType !== null) {
            $data['notice_type'] = $this->noticeType;
        }

        if ($this->isTop !== null) {
            $data['is_top'] = $this->isTop;
        }

        if ($this->isPopup !== null) {
            $data['is_popup'] = $this->isPopup;
        }

        if ($this->publishTime !== null) {
            $data['publish_time'] = $this->publishTime;
        }

        if ($this->expireTime !== null) {
            $data['expire_time'] = $this->convertExpireTime($this->expireTime);
        }

        if ($this->status !== null) {
            $data['status'] = $this->status;
        }

        return $data;
    }

    /**
     * 获取允许已发布通知更新的字段
     *
     * @return array
     */
    public function getPublishedUpdateFields(): array
    {
        $data = [];

        if ($this->isTop !== null) {
            $data['is_top'] = $this->isTop;
        }

        if ($this->isPopup !== null) {
            $data['is_popup'] = $this->isPopup;
        }

        if ($this->expireTime !== null) {
            $data['expire_time'] = $this->convertExpireTime($this->expireTime);
        }

        return $data;
    }

    /**
     * 转换过期时间格式
     *
     * @param mixed $expireTime
     * @return string|null
     */
    private function convertExpireTime(mixed $expireTime): ?string
    {
        if ($expireTime === null || $expireTime === '') {
            return null;
        }

        // 如果已经是日期格式，直接返回
        if (!is_numeric($expireTime) && strtotime($expireTime) !== false) {
            return $expireTime;
        }

        // 处理时间戳（10位秒或13位毫秒）
        if (is_numeric($expireTime) && $expireTime > 1000000000) {
            $seconds = $expireTime > 1000000000000 ? $expireTime / 1000 : $expireTime;
            return date('Y-m-d H:i:s', (int)$seconds);
        }

        return null;
    }
}
