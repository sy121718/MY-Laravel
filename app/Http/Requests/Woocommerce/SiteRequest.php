<?php
declare(strict_types=1);

namespace App\Http\Requests\Woocommerce;

use Illuminate\Foundation\Http\FormRequest;

/**
 * WooCommerce站点配置验证器
 */
class SiteRequest extends FormRequest
{
    /**
     * 确定用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        return true; // 权限验证在Service层处理
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        $path = $this->path();
        
        // 根据路径判断验证规则
        if (str_contains($path, 'permissions/assign')) {
            return $this->assignPermissionsRules();
        } elseif (str_contains($path, 'permissions/remove')) {
            return $this->removePermissionsRules();
        } elseif (str_contains($path, 'create')) {
            return $this->createRules();
        } elseif (str_contains($path, 'update')) {
            return $this->updateRules();
        } elseif (str_contains($path, 'delete') || str_contains($path, 'batchDelete')) {
            return $this->deleteRules();
        } else {
            return $this->listRules();
        }
    }

    /**
     * 创建站点配置验证规则
     */
    private function createRules(): array
    {
        return [
            'site_name' => [
                'required',
                'string',
                'max:255',
                'unique:woocommerce_site,site_name'
            ],
            'site_url' => [
                'required',
                'url',
                'max:500',
                'unique:woocommerce_site,site_url'
            ],
            'api_url' => [
                'required',
                'url',
                'max:500'
            ],
            'consumer_key' => [
                'required',
                'string',
                'max:255'
            ],
            'consumer_secret' => [
                'required',
                'string',
                'max:255'
            ],
            'status' => [
                'sometimes',
                'integer',
                'in:0,1'
            ]
        ];
    }

    /**
     * 更新站点配置验证规则
     */
    private function updateRules(): array
    {
        return [
            'id' => [
                'required',
                'integer',
                'min:1'
            ],
            'site_name' => [
                'sometimes',
                'string',
                'max:255'
            ],
            'site_url' => [
                'sometimes',
                'url',
                'max:500'
            ],
            'api_url' => [
                'sometimes',
                'url',
                'max:500'
            ],
            'consumer_key' => [
                'sometimes',
                'string',
                'max:255'
            ],
            'consumer_secret' => [
                'sometimes',
                'string',
                'max:255'
            ],
            'status' => [
                'sometimes',
                'integer',
                'in:0,1'
            ]
        ];
    }

    /**
     * 列表查询验证规则
     */
    private function listRules(): array
    {
        return [
            'search' => 'sometimes|string|max:255',
            'status' => 'sometimes|integer|in:0,1',
            'create_by' => 'sometimes|integer|min:1',
            'page' => 'sometimes|integer|min:1',
            'limit' => 'sometimes|integer|min:1|max:100',
            'id' => 'sometimes|string|in:asc,desc',
            'create_time' => 'sometimes|string|in:asc,desc',
            'update_time' => 'sometimes|string|in:asc,desc',
            'last_sync_time' => 'sometimes|string|in:asc,desc'
        ];
    }

    /**
     * 删除验证规则
     */
    private function deleteRules(): array
    {
        $path = $this->path();
        
        if (str_contains($path, 'batchDelete')) {
            return [
                'ids' => 'required|array|min:1',
                'ids.*' => 'integer|min:1'
            ];
        } else {
            return [
                'id' => 'required|integer|min:1'
            ];
        }
    }

    /**
     * 分配网站权限验证规则
     */
    private function assignPermissionsRules(): array
    {
        return [
            'admin_id' => [
                'required',
                'integer',
                'min:1',
                'exists:sys_admin,id'
            ],
            'site_ids' => [
                'sometimes',
                'array'
                // 移除 min:1 限制，允许空数组用于清空权限
            ],
            'site_ids.*' => [
                'integer',
                'min:1',
                'exists:woocommerce_site,id'
            ]
        ];
    }

    /**
     * 删除网站权限验证规则
     */
    private function removePermissionsRules(): array
    {
        return [
            'admin_id' => [
                'required',
                'integer',
                'min:1',
                'exists:sys_admin,id'
            ],
            'site_ids' => [
                'sometimes',
                'array',
                'min:1'
            ],
            'site_ids.*' => [
                'integer',
                'min:1',
                'exists:woocommerce_site,id'
            ]
        ];
    }

    /**
     * 自定义验证消息
     */
    public function messages(): array
    {
        return [
            'id.required' => '站点ID不能为空',
            'id.integer' => '站点ID必须为整数',
            'id.min' => '站点ID必须大于0',
            
            'ids.required' => '请选择要删除的站点配置',
            'ids.array' => 'IDs必须为数组',
            'ids.min' => '至少选择一个站点配置',
            'ids.*.integer' => '站点ID必须为整数',
            'ids.*.min' => '站点ID必须大于0',
            
            'site_name.required' => '站点名称不能为空',
            'site_name.max' => '站点名称不能超过255个字符',
            'site_name.unique' => '站点名称已存在',
            
            'site_url.required' => '站点URL不能为空',
            'site_url.url' => '站点URL格式不正确',
            'site_url.max' => '站点URL不能超过500个字符',
            'site_url.unique' => '站点URL已存在',
            
            'api_url.required' => 'API地址不能为空',
            'api_url.url' => 'API地址格式不正确',
            'api_url.max' => 'API地址不能超过500个字符',
            
            'consumer_key.required' => 'Consumer Key不能为空',
            'consumer_key.max' => 'Consumer Key不能超过255个字符',
            
            'consumer_secret.required' => 'Consumer Secret不能为空',
            'consumer_secret.max' => 'Consumer Secret不能超过255个字符',
            
            'status.integer' => '状态必须为整数',
            'status.in' => '状态值无效，只能为0或1',
            
            'search.string' => '搜索关键词必须为字符串',
            'search.max' => '搜索关键词不能超过255个字符',
            
            'page.integer' => '页码必须为整数',
            'page.min' => '页码必须大于0',
            
            'limit.integer' => '每页数量必须为整数',
            'limit.min' => '每页数量必须大于0',
            'limit.max' => '每页数量不能超过100',
            
            'create_by.integer' => '创建人ID必须为整数',
            'create_by.min' => '创建人ID必须大于0',
            
            // 权限管理相关消息
            'admin_id.required' => '管理员ID不能为空',
            'admin_id.integer' => '管理员ID必须为整数',
            'admin_id.min' => '管理员ID必须大于0',
            'admin_id.exists' => '管理员不存在',
            
            'site_ids.required' => '站点ID列表不能为空',
            'site_ids.array' => '站点ID列表必须为数组',
            'site_ids.min' => '至少选择一个站点',
            'site_ids.*.integer' => '站点ID必须为整数',
            'site_ids.*.min' => '站点ID必须大于0',
            'site_ids.*.exists' => '站点不存在'
        ];
    }

    /**
     * 自定义字段名称
     */
    public function attributes(): array
    {
        return [
            'site_name' => '站点名称',
            'site_url' => '站点URL',
            'api_url' => 'API地址',
            'consumer_key' => 'Consumer Key',
            'consumer_secret' => 'Consumer Secret',
            'status' => '状态',
            'admin_id' => '管理员ID',
            'site_ids' => '站点ID列表'
        ];
    }
}
