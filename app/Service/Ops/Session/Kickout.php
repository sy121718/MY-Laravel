<?php
declare(strict_types=1);

namespace App\Service\Ops\Session;

/**
 * 踢出单个会话
 *
 * 踢出指定ID的单个会话
 * 复用 BatchKickout 的逻辑
 *
 * @package App\Service\Ops\Session
 */
class Kickout
{
    public function __construct(
        protected BatchKickout $batchKickoutAction
    ) {}

    /**
     * 踢出指定会话
     *
     * @param int $id 会话ID
     * @return int 返回 1 表示成功，0 表示失败
     */
    public function handle(int $id)
    {
        return $this->batchKickoutAction->handle(['ids' => [$id]]);
    }
}
