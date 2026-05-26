<?php
declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\BaseRequest;
use App\Service\Notice\Dto\CreateNoticeDto;
use App\Service\Notice\Dto\UpdateNoticeDto;

/**
 * 通知请求验证器
 * 字段定义来源 DTO：CreateNoticeDto, UpdateNoticeDto
 */
class NoticeRequest extends BaseRequest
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
        $hasId = (bool) $this->input('id');

        return match(true) {
            $method === 'POST' && !$hasId => CreateNoticeDto::class,
            $method === 'POST' && $hasId => UpdateNoticeDto::class,
            $method === 'PUT' || $method === 'PATCH' => UpdateNoticeDto::class,
            default => null,
        };
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        $rules = [
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'type' => 'required|in:System,user,announcement',
            'priority' => 'required|in:low,normal,high,urgent',
            'status' => 'required|in:0,1',
            'publish_time' => 'nullable|date',
            'expire_time' => 'nullable|date|after:publish_time',
            'target_type' => 'required|in:all,role,user,department',
            'target_ids' => 'nullable|array',
            'target_ids.*' => 'integer|min:1',
            'ids' => 'required|array',
            'ids.*' => 'integer|min:1'
        ];

        // 根据请求方法动态调整规则
        if ($this->isMethod('post')) {
            // 创建通知
            if ($this->routeIs('notice.create')) {
                $rules['title'] .= '|unique:notice,title';
            }
        } elseif ($this->isMethod('put') || $this->isMethod('patch')) {
            // 更新通知
            $rules['title'] .= '|unique:notice,title,' . $this->input('id');
            $rules['id'] = 'required|integer|min:1';
        } elseif ($this->isMethod('delete')) {
            // 删除通知
            $rules = ['id' => 'required|integer|min:1'];
        } elseif ($this->isMethod('get')) {
            // GET请求 - 列表查询或详情查询
            $rules = array_merge(
                $this->getPaginationRules(),
                $this->getStatusRules(),
                [
                    'title' => 'nullable|string|max:255',
                    'type' => 'nullable|in:System,user,announcement',
                    'priority' => 'nullable|in:low,normal,high,urgent',
                    'date_from' => 'nullable|date',
                    'date_to' => 'nullable|date|after_or_equal:date_from',
                ]
            );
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
            'title.required' => '通知标题不能为空',
            'title.string' => '通知标题必须是字符串',
            'title.max' => '通知标题不能超过255个字符',
            'title.unique' => '通知标题已存在',
            'content.required' => '通知内容不能为空',
            'content.string' => '通知内容必须是字符串',
            'type.required' => '通知类型不能为空',
            'type.in' => '通知类型必须是：System,user,announcement',
            'priority.required' => '优先级不能为空',
            'priority.in' => '优先级必须是：low,normal,high,urgent',
            'status.required' => '状态不能为空',
            'status.in' => '状态必须是0或1',
            'publish_time.date' => '发布时间格式不正确',
            'expire_time.date' => '过期时间格式不正确',
            'expire_time.after' => '过期时间必须晚于发布时间',
            'target_type.required' => '目标类型不能为空',
            'target_type.in' => '目标类型必须是：all,role,user,department',
            'target_ids.array' => '目标ID列表必须是数组',
            'target_ids.*.integer' => '目标ID必须是整数',
            'target_ids.*.min' => '目标ID必须大于0',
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
            'title' => '通知标题',
            'content' => '通知内容',
            'type' => '通知类型',
            'priority' => '优先级',
            'status' => '状态',
            'publish_time' => '发布时间',
            'expire_time' => '过期时间',
            'target_type' => '目标类型',
            'target_ids' => '目标ID列表',
            'page' => '页码',
            'limit' => '每页数量',
            'ids' => 'ID列表'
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
}
