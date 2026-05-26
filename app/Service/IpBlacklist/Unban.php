<?php
declare(strict_types=1);

namespace App\Service\IpBlacklist;

use App\Models\IpBlacklist\IpBlacklistModel;
use App\Service\IpBlacklist\Dto\UpdateBanDto;

/**
 * 解除 IP 拉黑
 *
 * 负责解除 IP 的拉黑状态
 */
class Unban
{
    public function __construct(
        protected IpBlacklistModel $model
    ) {}

    /**
     * 解除 IP 拉黑
     *
     * @param UpdateBanDto $dto 更新数据
     * @return array 返回更新后的拉黑记录信息
     */
    public function handle(UpdateBanDto $dto): array
    {
        $record = $this->model->find($dto->id);
        !$record && paramError('拉黑记录不存在');

        // 只能解除生效中的拉黑
        if ($record->status !== IpBlacklistModel::STATUS_ACTIVE) {
            paramError('该拉黑记录已失效或已被解除');
        }

        $updateData = [
            'status' => IpBlacklistModel::STATUS_MANUAL_LIFTED,
            'update_time' => now(),
        ];

        // 如果提供了新备注，更新备注
        if ($dto->remark !== null) {
            $updateData['remark'] = $dto->remark;
        }

        $record->update($updateData);

        return UpdateBanDto::dbToFront($record->fresh()->toArray());
    }

    /**
     * 根据 IP 地址解除所有生效中的拉黑
     *
     * @param string $ipAddress IP 地址
     * @return int 解除的记录数量
     */
    public function unbanByIp(string $ipAddress): int
    {
        $result = $this->model
            ->where('ip_address', $ipAddress)
            ->where('status', IpBlacklistModel::STATUS_ACTIVE)
            ->update([
                'status' => IpBlacklistModel::STATUS_MANUAL_LIFTED,
                'update_time' => now(),
            ]);
        return $result;
    }
}
