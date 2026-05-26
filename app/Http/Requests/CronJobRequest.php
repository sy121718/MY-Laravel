<?php
declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\BaseRequest;
use App\Service\CronJob\Dto\CreateCronJobDto;
use App\Service\CronJob\Dto\UpdateCronJobDto;

/**
 * 定时任务验证器
 * 字段定义来源 DTO：CreateCronJobDto, UpdateCronJobDto
 */
class CronJobRequest extends BaseRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 获取关联的 DTO 类名
     */
    protected function getDtoClass(): ?string
    {
        $method = $this->method();
        $hasId = (bool) $this->input('id');

        return match(true) {
            $method === 'POST' && !$hasId => CreateCronJobDto::class,
            $method === 'POST' && $hasId => UpdateCronJobDto::class,
            $method === 'PUT' || $method === 'PATCH' => UpdateCronJobDto::class,
            default => null,
        };
    }

    public function rules(): array
    {
        $method = $this->method();

        // GET - 查询
        if ($method === 'GET') {
            return array_merge($this->getPaginationRules(), $this->getSearchRules(), $this->getStatusRules(), [
                'job_category' => 'nullable|string|max:50',
                'sort_field' => 'nullable|string|in:id,sort_order,last_sync_time,create_time',
            ]);
        }

        // POST - 创建
        if ($method === 'POST' && !$this->input('id')) {
            return [
                'job_name' => 'required|string|max:100',
                'job_category' => 'nullable|string|max:50',
                'description' => 'nullable|string|max:500',
                'cron_expression' => 'required|string|max:100',
                'command' => 'required|string|max:500',
                'status' => 'nullable|in:0,1',
                'sort_order' => 'nullable|integer|min:0',
            ];
        }

        // PUT/PATCH - 更新
        return [
            'id' => 'required|integer|min:1|exists:sys_cron_job,id',
            'job_name' => 'nullable|string|max:100',
            'job_category' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:500',
            'cron_expression' => 'nullable|string|max:100',
            'command' => 'nullable|string|max:500',
            'status' => 'nullable|in:0,1',
            'sort_order' => 'nullable|integer|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'job_name.required' => '任务名称不能为空',
            'cron_expression.required' => 'Cron表达式不能为空',
            'command.required' => '执行命令不能为空',
            'id.required' => 'ID不能为空',
            'id.exists' => '任务不存在',
        ];
    }

    protected function prepareForValidationInternal(): void
    {
        if ($this->route('id')) {
            $this->merge(['id' => $this->route('id')]);
        }
    }
}
