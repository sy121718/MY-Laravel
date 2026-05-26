<?php
declare(strict_types=1);

namespace App\Service\Config;

use App\Models\Config\SysConfigModel;
use App\Service\Config\Dto\UpdateConfigDto;
use App\Service\Log\RecordOperation;
use App\Service\Traits\CheckOwnership;

/**
 * 更新配置
 */
class Update
{
    use CheckOwnership;

    public function __construct(
        protected SysConfigModel $configModel
    ) {}

    /**
     * 更新配置
     */
    public function handle(UpdateConfigDto $dto): array
    {
        $config = $this->configModel->find($dto->id);
        !$config && paramError('配置不存在');

        // 所有权验证：只有超级管理员或配置创建者可以修改
        $this->checkOwnership($config, 'create_by');

        if ($dto->groupKey && $dto->groupKey !== $config->group_key) {
            $this->configModel->where('group_key', $dto->groupKey)
                ->where('id', '!=', $dto->id)
                ->exists() && paramError('配置分组键已存在');
        }

        $oldData = $config->toArray();

        $updateData = $dto->toDbArrayFiltered();
        unset($updateData['id']); // 移除 id 字段
        $updateData['update_by'] = currentUser('id');
        $updateData['update_time'] = now();

        $config->update($updateData);

        // 记录操作日志
        RecordOperation::success(
            '更新系统配置',
            ['id' => $dto->id, 'old_data' => $oldData],
            ['id' => $dto->id]
        );

        return UpdateConfigDto::dbToFront($config->fresh()->toArray());
    }
}
