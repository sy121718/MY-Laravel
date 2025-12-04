<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DepartmentRequest extends FormRequest
{
    /**
     * 确定用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        $rules = [
            'dept_name' => 'required|string|max:100',
            'parent_id' => 'nullable|integer|min:0',
            'status' => 'required|in:0,1',
            'remark' => 'nullable|string|max:500',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
            'ids' => 'required|array',
            'ids.*' => 'integer|min:1'
        ];

        // 根据请求方法动态调整规则
        if ($this->isMethod('post')) {
            // 创建时验证部门名称唯一性
            $rules['dept_name'] .= '|unique:sys_department,dept_name';
        } elseif ($this->isMethod('put') || $this->isMethod('patch')) {
            // 更新时排除当前记录
            $rules['dept_name'] .= '|unique:sys_department,dept_name,' . $this->input('id');
            $rules['id'] = 'required|integer|min:1|exists:sys_department,id';
        } elseif ($this->isMethod('delete')) {
            // 删除时只需要ID
            $rules = ['id' => 'required|integer|min:1|exists:sys_department,id'];
        } elseif ($this->isMethod('get')) {
            // GET请求 - 列表查询或详情查询
            $rules = [
                'page' => 'nullable|integer|min:1',
                'limit' => 'nullable|integer|min:1|max:100',
                'dept_name' => 'nullable|string|max:100',
                'status' => 'nullable|in:0,1',
                'parent_id' => 'nullable|integer|min:0',
                'id' => 'nullable|integer|min:1|exists:sys_department,id',
            ];
        }

        return $rules;
    }

    /**
     * 获取验证错误消息
     */
    public function messages(): array
    {
        return [
            'id.required' => 'ID不能为空',
            'id.integer' => 'ID必须是整数',
            'id.min' => 'ID必须大于0',
            'id.exists' => '部门不存在',
            'dept_name.required' => '部门名称不能为空',
            'dept_name.string' => '部门名称必须是字符串',
            'dept_name.max' => '部门名称不能超过100个字符',
            'dept_name.unique' => '部门名称已存在',
            'parent_id.integer' => '上级部门ID必须是整数',
            'parent_id.min' => '上级部门ID必须大于等于0',
            'status.required' => '状态不能为空',
            'status.in' => '状态必须是0或1',
            'remark.string' => '备注必须是字符串',
            'remark.max' => '备注不能超过500个字符',
            'page.integer' => '页码必须是整数',
            'page.min' => '页码必须大于0',
            'limit.integer' => '每页数量必须是整数',
            'limit.min' => '每页数量必须大于0',
            'limit.max' => '每页数量不能超过100',
            'ids.required' => 'ID列表不能为空',
            'ids.array' => 'ID列表必须是数组',
            'ids.*.integer' => 'ID必须是整数',
            'ids.*.min' => 'ID必须大于0'
        ];
    }

    /**
     * 获取验证属性名称
     */
    public function attributes(): array
    {
        return [
            'id' => 'ID',
            'dept_name' => '部门名称',
            'parent_id' => '上级部门',
            'status' => '状态',
            'remark' => '备注',
            'page' => '页码',
            'limit' => '每页数量',
            'ids' => 'ID列表'
        ];
    }

    /**
     * 准备验证数据 - 将路由参数合并到验证数据中
     */
    protected function prepareForValidation()
    {
        if ($this->route('id')) {
            $this->merge([
                'id' => $this->route('id'),
            ]);
        }
    }
}
