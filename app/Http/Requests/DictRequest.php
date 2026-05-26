<?php
declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 数据字典验证器
 */
class DictRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $method = $this->method();

        // GET - 查询列表
        if ($method === 'GET') {
            return array_merge(
                $this->getPaginationRules(),
                $this->getSearchRules(),
                $this->getStatusRules(),
                [
                    'dict_name' => 'nullable|string|max:50',
                    'dict_code' => 'nullable|string|max:50',
                    'dict_type' => 'nullable|string|max:50',
                    'dict_id' => 'nullable|integer|min:1|exists:sys_dict,id',
                    'group_by_type' => 'nullable|boolean',
                ]
            );
        }

        // POST - 创建
        if ($method === 'POST' && !$this->input('id')) {
            return [
                'dict_name' => 'required|string|max:50',
                'dict_code' => 'required|string|max:50|unique:sys_dict,dict_code',
                'dict_type' => 'nullable|string|max:50',
                'status' => 'required|in:0,1',
            ];
        }

        // PUT/PATCH - 更新
        return [
            'id' => 'required|integer|min:1|exists:sys_dict,id',
            'dict_name' => 'nullable|string|max:50',
            'dict_code' => 'nullable|string|max:50|unique:sys_dict,dict_code,{id}',
            'dict_type' => 'nullable|string|max:50',
            'status' => 'nullable|in:0,1',
        ];
    }

    public function messages(): array
    {
        return [
            'dict_name.required' => '字典名称不能为空',
            'dict_code.required' => '字典编码不能为空',
            'dict_code.unique' => '字典编码已存在',
            'status.in' => '状态值错误',
            'id.required' => 'ID不能为空',
            'id.exists' => '字典不存在',
            'dict_id.exists' => '字典不存在',
        ];
    }

    protected function prepareForValidation()
    {
        if ($this->route('id')) {
            $this->merge(['id' => $this->route('id')]);
        }
    }
}
