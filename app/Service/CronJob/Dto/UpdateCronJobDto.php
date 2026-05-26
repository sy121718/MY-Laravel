<?php
declare(strict_types=1);

namespace App\Service\CronJob\Dto;

use App\common\Dto\BaseDto;

/**
 * 更新定时任务 DTO
 *
 * 用于更新定时任务时的数据传输
 */
class UpdateCronJobDto extends BaseDto
{
    /**
     * 前端字段名 => 数据库字段名 映射
     *
     * @var array<string, string>
     */
    protected static array $fields = [
        'id' => 'id',
        'job_name' => 'job_name',
        'cron_expression' => 'cron_expression',
        'command' => 'command',
        'job_category' => 'job_category',
        'description' => 'description',
        'status' => 'status',
        'sort_order' => 'sort_order',
    ];

    public function __construct(
        /** @var int 任务ID */
        public readonly int $id,
        /** @var string|null 任务名称 */
        public readonly ?string $jobName = null,
        /** @var string|null Cron表达式 */
        public readonly ?string $cronExpression = null,
        /** @var string|null 执行命令 */
        public readonly ?string $command = null,
        /** @var string|null 任务分类 */
        public readonly ?string $jobCategory = null,
        /** @var string|null 任务描述 */
        public readonly ?string $description = null,
        /** @var int|null 状态：1=启用，0=禁用 */
        public readonly ?int $status = null,
        /** @var int|null 排序号 */
        public readonly ?int $sortOrder = null
    ) {}

    /**
     * @inheritDoc
     */
    public static function fromArray(array $data): static
    {
        return new self(
            id: $data['id'],
            jobName: $data['job_name'] ?? null,
            cronExpression: $data['cron_expression'] ?? null,
            command: $data['command'] ?? null,
            jobCategory: $data['job_category'] ?? null,
            description: $data['description'] ?? null,
            status: $data['status'] ?? null,
            sortOrder: $data['sort_order'] ?? null
        );
    }
}
