<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EmailRequest extends FormRequest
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
            'subject' => 'required|string|max:255',
            'content' => 'required|string',
            'recipients' => 'required|array',
            'recipients.*' => 'email|max:255',
            'template_id' => 'nullable|integer|min:1',
            'config_id' => 'nullable|integer|min:1',
            'priority' => 'required|in:low,normal,high,urgent',
            'send_time' => 'nullable|date|after:now',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
        ];

        // 根据请求方法动态调整规则
        if ($this->isMethod('post')) {
            // 发送邮件
            if ($this->routeIs('email.send')) {
                $rules['subject'] .= '|unique:email_send_record,subject';
            }
        } elseif ($this->isMethod('get')) {
            // GET请求 - 列表查询
            $rules = [
                'page' => 'nullable|integer|min:1',
                'limit' => 'nullable|integer|min:1|max:100',
                'subject' => 'nullable|string|max:255',
                'status' => 'nullable|in:pending,sent,failed',
                'date_from' => 'nullable|date',
                'date_to' => 'nullable|date|after_or_equal:date_from',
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
            'subject.required' => '邮件主题不能为空',
            'subject.string' => '邮件主题必须是字符串',
            'subject.max' => '邮件主题不能超过255个字符',
            'content.required' => '邮件内容不能为空',
            'content.string' => '邮件内容必须是字符串',
            'recipients.required' => '收件人不能为空',
            'recipients.array' => '收件人必须是数组',
            'recipients.*.email' => '收件人邮箱格式不正确',
            'recipients.*.max' => '收件人邮箱不能超过255个字符',
            'template_id.integer' => '模板ID必须是整数',
            'template_id.min' => '模板ID必须大于0',
            'config_id.integer' => '配置ID必须是整数',
            'config_id.min' => '配置ID必须大于0',
            'priority.required' => '优先级不能为空',
            'priority.in' => '优先级必须是：low,normal,high,urgent',
            'send_time.date' => '发送时间格式不正确',
            'send_time.after' => '发送时间必须晚于当前时间',
        ];
    }

    /**
     * 获取验证属性名称
     */
    public function attributes(): array
    {
        return [
            'subject' => '邮件主题',
            'content' => '邮件内容',
            'recipients' => '收件人',
            'template_id' => '模板ID',
            'config_id' => '配置ID',
            'priority' => '优先级',
            'send_time' => '发送时间',
        ];
    }
}
