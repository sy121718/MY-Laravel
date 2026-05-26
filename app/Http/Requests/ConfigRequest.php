<?php
declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\BaseRequest;
use App\Service\Config\Dto\CreateConfigDto;
use App\Service\Config\Dto\UpdateConfigDto;

/**
 * 系统配置验证器
 * 字段定义来源 DTO：CreateConfigDto, UpdateConfigDto
 */
class ConfigRequest extends BaseRequest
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
            $method === 'POST' && !$hasId => CreateConfigDto::class,
            $method === 'POST' && $hasId => UpdateConfigDto::class,
            $method === 'PUT' || $method === 'PATCH' => UpdateConfigDto::class,
            default => null,
        };
    }

    public function rules(): array
    {
        $method = $this->method();

        // GET - 查询列表
        if ($method === 'GET') {
            return array_merge($this->getPaginationRules(), $this->getSearchRules(), $this->getStatusRules(), [
                'group_key' => 'nullable|string|max:50',
                'group_name' => 'nullable|string|max:100',
                'sort_field' => 'nullable|in:id,create_time,update_time',
            ]);
        }

        // POST - 创建
        if ($method === 'POST' && !$this->input('id')) {
            return [
                'group_key' => 'required|string|max:50|unique:sys_config,group_key',
                'group_name' => 'required|string|max:100',
                'config_data' => 'nullable|array',
                'config_data.*' => 'nullable|string',
                'remark' => 'nullable|string|max:500',
                'status' => 'required|in:0,1',
            ];
        }

        // PUT/PATCH - 更新
        return [
            'id' => 'required|integer|min:1|exists:sys_config,id',
            'group_key' => 'nullable|string|max:50|unique:sys_config,group_key,{id}',
            'group_name' => 'nullable|string|max:100',
            'config_data' => 'nullable|array',
            'config_data.*' => 'nullable|string',
            'remark' => 'nullable|string|max:500',
            'status' => 'nullable|in:0,1',
        ];
    }

    public function messages(): array
    {
        return [
            'group_key.required' => '配置分组键不能为空',
            'group_key.unique' => '配置分组键已存在',
            'group_name.required' => '配置分组名称不能为空',
            'status.in' => '状态值错误',
            'id.required' => 'ID不能为空',
            'id.exists' => '配置不存在',
        ];
    }

    protected function prepareForValidationInternal(): void
    {
        if ($this->route('id')) {
            $this->merge(['id' => $this->route('id')]);
        }
    }
}
