<?php
declare(strict_types=1);

namespace App\Service\Ops\Session;

use App\Models\Admin\SysAdminSessionsModel;

/**
 * 获取会话详情
 *
 * 根据会话ID获取会话的详细信息
 *
 * @package App\Service\Ops\Session
 */
class GetInfo
{
    public function __construct(
        protected SysAdminSessionsModel $sessionModel
    ) {}

    /**
     * 获取会话详情
     *
     * @param int $id 会话ID
     * @return SysAdminSessionsModel 会话模型
     */
    public function handle(int $id)
    {
        $session = $this->sessionModel->find($id);

        !$session && paramError('会话不存在');

        return $session;
    }
}
