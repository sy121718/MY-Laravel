<?php
declare(strict_types=1);

namespace App\Service\Config;

use App\Models\Config\SysConfigModel;
use App\Service\Config\Dto\CreateConfigDto;
use App\Service\Log\RecordOperation;

/**
 * 创建配置分组
 */
class Create
{
    public function __construct(
        protected SysConfigModel $configModel
    ) {}

    /**
     * 创建配置分组
     */
    public function handle(CreateConfigDto $dto): array
    {
        empty($dto->groupKey) && paramError('配置分组键不能为空');
        empty($dto->groupName) && paramError('配置分组名称不能为空');

        $this->configModel->where('group_key', $dto->groupKey)->exists()
            && paramError('配置分组键已存在');

        $dbData = $dto->toDbArray();
        $dbData['create_by'] = currentUser('id') ?? 1;
        $dbData['create_time'] = now();

        $config = $this->configModel->create($dbData);

        // 记录操作日志
        RecordOperation::success(
            '创建系统配置',
            ['group_key' => $dto->groupKey, 'group_name' => $dto->groupName],
            ['id' => $config->id]
        );

        return CreateConfigDto::dbToFront($config->fresh()->toArray());
    }
}
