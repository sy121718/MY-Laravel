<?php
declare(strict_types=1);

namespace App\Http\Controllers\Notify;

use App\Http\Controllers\Controller;
use App\Service\Email\Config as EmailConfigAction;
use App\Service\Email\Send as EmailSendAction;
use App\Service\Email\Template as EmailTemplateAction;
use App\Http\Requests\EmailRequest;
use Illuminate\Http\JsonResponse;

/**
 * 邮件管理控制器 - PHP8+ 现代化版本
 */
class Email extends Controller
{
    /**
     * 获取邮件配置列表
     * @param EmailRequest $request
     * @return JsonResponse
     */
    public function index(EmailRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(EmailConfigAction\GetList::class)->handle($data);
        return $this->success($result, '获取邮件列表成功');
    }

    /**
     * 获取邮件配置详情
     * TODO: 需要创建 EmailConfigAction\GetInfo Action
     * @param EmailRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function show(EmailRequest $request, int $id): JsonResponse
    {
        // 暂时使用 Model 直接查询，等待创建 GetInfo Action
        $result = \App\Models\Email\EmailConfigModel::find($id);
        !$result && paramError('邮件配置不存在');
        return $this->success($result, '获取邮件详情成功');
    }

    /**
     * 发送邮件
     * @param EmailRequest $request
     * @return JsonResponse
     */
    public function send(EmailRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(EmailSendAction\Send::class)->handle($data);
        return $this->success($result, '邮件发送成功');
    }

    /**
     * 创建邮件模板
     * @param EmailRequest $request
     * @return JsonResponse
     */
    public function createTemplate(EmailRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(EmailTemplateAction\Create::class)->handle($data);
        return $this->success($result, '创建邮件模板成功');
    }

    /**
     * 更新邮件模板
     * @param EmailRequest $request
     * @return JsonResponse
     */
    public function updateTemplate(EmailRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(EmailTemplateAction\Update::class)->handle($data);
        return $this->success($result, '更新邮件模板成功');
    }

    /**
     * 删除邮件模板
     * @param EmailRequest $request
     * @return JsonResponse
     */
    public function deleteTemplate(EmailRequest $request): JsonResponse
    {
        $data = $request->validated();
        app(EmailTemplateAction\Delete::class)->handle($data);
        return $this->success(null, '删除邮件模板成功');
    }

    /**
     * 获取模板列表
     * @param EmailRequest $request
     * @return JsonResponse
     */
    public function getTemplateList(EmailRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(EmailTemplateAction\GetList::class)->handle($data);
        return $this->success($result, '获取模板列表成功');
    }

    /**
     * 获取邮件配置
     * TODO: 需要创建 EmailConfigAction\Get Action
     * @param EmailRequest $request
     * @return JsonResponse
     */
    public function getConfig(EmailRequest $request): JsonResponse
    {
        $data = $request->validated();
        // 暂时返回第一个配置
        $result = \App\Models\Email\EmailConfigModel::where('status', 1)->first();
        return $this->success($result, '获取邮件配置成功');
    }

    /**
     * 更新邮件配置
     * @param EmailRequest $request
     * @return JsonResponse
     */
    public function updateConfig(EmailRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(EmailConfigAction\Update::class)->handle($data);
        return $this->success($result, '更新邮件配置成功');
    }

    /**
     * 测试邮件连接
     * @param EmailRequest $request
     * @return JsonResponse
     */
    public function testConnection(EmailRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(EmailSendAction\Test::class)->handle($data);
        return $this->success($result, '邮件测试成功');
    }

    /**
     * 批量发送邮件
     * @param EmailRequest $request
     * @return JsonResponse
     */
    public function batchSend(EmailRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(EmailSendAction\BatchSend::class)->handle($data);
        return $this->success($result, '批量发送邮件成功');
    }

    /**
     * 获取发送记录列表
     * @param EmailRequest $request
     * @return JsonResponse
     */
    public function getSendRecords(EmailRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(EmailSendAction\GetRecordList::class)->handle($data);
        return $this->success($result, '获取发送记录成功');
    }

    /**
     * 创建邮件配置
     * @param EmailRequest $request
     * @return JsonResponse
     */
    public function createConfig(EmailRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(EmailConfigAction\Create::class)->handle($data);
        return $this->success($result, '创建邮件配置成功');
    }

    /**
     * 删除邮件配置
     * @param EmailRequest $request
     * @return JsonResponse
     */
    public function deleteConfig(EmailRequest $request): JsonResponse
    {
        $data = $request->validated();
        app(EmailConfigAction\Delete::class)->handle($data);
        return $this->success(null, '删除邮件配置成功');
    }
}
