<?php
declare(strict_types=1);

namespace App\Service\CronJob\Dto;

use App\common\Dto\BaseDto;

/**
 * 创建定时任务 DTO
 *
 * 用于创建定时任务时的数据传输
 * 自动处理 snake_case ↔ camelCase 字段转换
 */
class CreateCronJobDto extends BaseDto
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
        /** @var string 任务名称 */
        public readonly string $jobName,
        /** @var string Cron表达式 */
        public readonly string $cronExpression,
        /** @var string 执行命令 */
        public readonly string $command,
        /** @var string|null 任务分类 */
        public readonly ?string $jobCategory = null,
        /** @var string|null 任务描述 */
        public readonly ?string $description = null,
        /** @var int 状态：1=启用，0=禁用 */
        public readonly int $status = 1,
        /** @var int|null 排序号 */
        public readonly ?int $sortOrder = null
    ) {}
}
