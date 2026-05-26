<?php
declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\BaseRequest;
use App\Service\IpBlacklist\Dto\CreateBanDto;
use App\Service\IpBlacklist\Dto\QueryListDto;
use App\Service\IpBlacklist\Dto\UpdateBanDto;

/**
 * IP 拉黑请求验证器
 *
 * 字段定义来源 DTO：CreateBanDto, QueryListDto, UpdateBanDto
 */
class IpBlacklistRequest extends BaseRequest
{
    /**
     * 确定用户是否有权限进行此请求
     */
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
        $uri = $this->route()->uri ?? '';

        return match(true) {
            str_contains($uri, 'ban') && $method === 'POST' => CreateBanDto::class,
            str_contains($uri, 'unban') && $method === 'POST' => UpdateBanDto::class,
            str_contains($uri, 'index') || str_contains($uri, 'list') => QueryListDto::class,
            str_contains($uri, 'check') => null, // check 不需要 DTO
            default => null,
        };
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        $action = $this->input('action') ?? $this->getRouteAction();

        return match($action) {
            'list', 'index' => $this->getListRules(),
            'ban' => $this->getBanRules(),
            'unban' => $this->getUnbanRules(),
            'batchUnban' => $this->getBatchUnbanRules(),
            'check' => $this->getCheckRules(),
            default => $this->getDefaultRules(),
        };
    }

    /**
     * 获取验证错误消息
     */
    public function messages(): array
    {
        return [
            // IP 地址
            'ip_address.required' => 'IP地址不能为空',
            'ip_address.ip' => 'IP地址格式不正确',
            'ip_address.max' => 'IP地址不能超过45个字符',

            // 错误类型
            'error_type.required' => '错误类型不能为空',
            'error_type.in' => '错误类型必须是：login_failure,api_abuse,sql_injection,xss_attack,other',

            // 拉黑原因
            'ban_reason.string' => '拉黑原因必须是字符串',
            'ban_reason.max' => '拉黑原因不能超过500个字符',

            // 拉黑时长
            'ban_duration.integer' => '拉黑时长必须是整数',
            'ban_duration.min' => '拉黑时长必须大于0',

            // 记录ID
            'id.required' => '记录ID不能为空',
            'id.integer' => '记录ID必须是整数',
            'id.min' => '记录ID必须大于0',

            // 批量操作
            'ids.required' => '请选择要操作的记录',
            'ids.array' => 'ID列表必须是数组',
            'ids.min' => '至少选择1条记录',
            'ids.*.integer' => '记录ID必须是整数',
            'ids.*.min' => '记录ID必须大于0',

            // 状态
            'status.in' => '状态必须是：0=已失效，1=生效中，2=手动解除',

            // 备注
            'remark.string' => '备注必须是字符串',
            'remark.max' => '备注不能超过500个字符',

            // 查询参数
            'page.integer' => '页码必须是整数',
            'page.min' => '页码必须大于0',
            'limit.integer' => '每页数量必须是整数',
            'limit.min' => '每页数量必须大于0',
            'limit.max' => '每页数量不能超过100',
        ];
    }

    /**
     * 获取验证属性名称
     */
    public function attributes(): array
    {
        return [
            'ip_address' => 'IP地址',
            'error_type' => '错误类型',
            'ban_reason' => '拉黑原因',
            'ban_duration' => '拉黑时长',
            'id' => '记录ID',
            'ids' => '记录列表',
            'status' => '状态',
            'remark' => '备注',
            'page' => '页码',
            'limit' => '每页数量',
        ];
    }

    /**
     * 准备验证数据 - 将路由参数合并到验证数据中
     */
    protected function prepareForValidationInternal(): void
    {
        if ($this->route('id')) {
            $this->merge([
                'id' => $this->route('id'),
            ]);
        }
    }

    /**
     * 获取路由动作
     */
    private function getRouteAction(): string
    {
        $routeName = $this->route()->getName() ?? '';
        $method = $this->method();
        $uri = $this->path();

        if (str_contains($uri, 'index') || str_contains($uri, 'list')) {
            return 'list';
        }

        if (str_contains($uri, 'ban') && $method === 'POST') {
            return 'ban';
        }

        if (str_contains($uri, 'unban') && $method === 'POST') {
            return str_contains($uri, 'batch') ? 'batchUnban' : 'unban';
        }

        if (str_contains($uri, 'check')) {
            return 'check';
        }

        return match($method) {
            'GET' => 'list',
            'POST' => 'ban',
            default => 'default',
        };
    }

    /**
     * 获取列表验证规则
     */
    private function getListRules(): array
    {
        return array_merge(
            $this->getPaginationRules(),
            [
                'ip_address' => 'nullable|string|max:45',
                'error_type' => 'nullable|in:login_failure,api_abuse,sql_injection,xss_attack,other',
                'status' => 'nullable|in:0,1,2',
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date|after_or_equal:start_date',
            ]
        );
    }

    /**
     * 获取拉黑验证规则
     */
    private function getBanRules(): array
    {
        return [
            'ip_address' => 'required|string|max:45',
            'error_type' => 'required|in:login_failure,api_abuse,sql_injection,xss_attack,other',
            'ban_reason' => 'nullable|string|max:500',
            'ban_duration' => 'nullable|integer|min:1',
            'remark' => 'nullable|string|max:500',
        ];
    }

    /**
     * 获取解除拉黑验证规则
     */
    private function getUnbanRules(): array
    {
        return [
            'id' => 'required|integer|min:1',
            'remark' => 'nullable|string|max:500',
        ];
    }

    /**
     * 获取批量解除拉黑验证规则
     */
    private function getBatchUnbanRules(): array
    {
        return [
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|min:1',
        ];
    }

    /**
     * 获取检查 IP 验证规则
     */
    private function getCheckRules(): array
    {
        return [
            'ip_address' => 'required|string|max:45',
        ];
    }

    /**
     * 获取默认验证规则
     */
    private function getDefaultRules(): array
    {
        return $this->getPaginationRules();
    }
}
