<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfigRequest extends FormRequest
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
            'config_key' => 'required|string|max:100|alpha_dash',
            'config_name' => 'required|string|max:100',
            'config_value' => 'nullable|string|max:65535',
            'config_type' => 'required|in:string,int,bool,json,file,image',
            'group_name' => 'nullable|string|max:50',
            'sort_order' => 'nullable|integer|min:0',
            'status' => 'required|in:0,1',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
            'ids' => 'required|array',
            'ids.*' => 'integer|min:1'
        ];

        // 根据请求方法动态调整规则
        if ($this->isMethod('post')) {
            // 创建时添加唯一性验证
            $rules['config_key'] .= '|unique:sys_config,config_key';
        } elseif ($this->isMethod('put') || $this->isMethod('patch')) {
            // 更新时排除当前记录
            $rules['config_key'] .= '|unique:sys_config,config_key,' . $this->input('id');
            $rules['id'] = 'required|integer|min:1';
        } elseif ($this->isMethod('delete')) {
            // 删除时只需要ID
            $rules = ['id' => 'required|integer|min:1'];
        } elseif ($this->isMethod('get')) {
            // GET请求 - 列表查询或详情查询
            $rules = [
                'page' => 'nullable|integer|min:1',
                'limit' => 'nullable|integer|min:1|max:100',
                'config_key' => 'nullable|string|max:100',
                'config_name' => 'nullable|string|max:100',
                'status' => 'nullable|in:0,1',
                'group_name' => 'nullable|string|max:50',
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
            'config_key.required' => '配置键名不能为空',
            'config_key.string' => '配置键名必须是字符串',
            'config_key.max' => '配置键名不能超过100个字符',
            'config_key.alpha_dash' => '配置键名只能包含字母、数字、下划线和破折号',
            'config_key.unique' => '配置键名已存在',
            'config_name.required' => '配置名称不能为空',
            'config_name.string' => '配置名称必须是字符串',
            'config_name.max' => '配置名称不能超过100个字符',
            'config_value.string' => '配置值必须是字符串',
            'config_value.max' => '配置值不能超过65535个字符',
            'config_type.required' => '配置类型不能为空',
            'config_type.in' => '配置类型必须是：string,int,bool,json,file,image',
            'group_name.string' => '配置分组必须是字符串',
            'group_name.max' => '配置分组不能超过50个字符',
            'sort_order.integer' => '排序必须是整数',
            'sort_order.min' => '排序必须大于等于0',
            'status.required' => '状态不能为空',
            'status.in' => '状态必须是0或1',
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
            'config_key' => '配置键名',
            'config_name' => '配置名称',
            'config_value' => '配置值',
            'config_type' => '配置类型',
            'group_name' => '配置分组',
            'sort_order' => '排序',
            'status' => '状态',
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
