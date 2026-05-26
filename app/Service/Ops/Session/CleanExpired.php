<?php
declare(strict_types=1);

namespace App\Service\Ops\Session;

use App\Models\Admin\SysAdminSessionsModel;

/**
 * 清理过期会话
 *
 * 定期清理已过期的会话记录
 * 通常由定时任务调用
 *
 * @package App\Service\Ops\Session
 */
class CleanExpired
{
    public function __construct(
        protected SysAdminSessionsModel $sessionModel
    ) {}

    /**
     * 清理所有过期的会话
     *
     * 删除 expires_at 字段小于当前时间的所有会话记录
     *
     * @return int 返回删除的记录数
     */
    public function handle(): int
    {
        return $this->sessionModel->where('expires_at', '<', now())->delete();
    }
}
