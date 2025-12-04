<?php
declare(strict_types=1);

namespace App\Http\Controllers\Notify;

use App\Http\Controllers\Controller;
use App\Services\Notify\EmailService;
use App\Http\Requests\EmailRequest;
use Illuminate\Http\JsonResponse;

/**
 * 邮件管理控制器 - PHP8+ 现代化版本
 */
class Email extends Controller
{
    public function __construct(
        protected EmailService $emailService,
    ) {}

    /**
     * 获取邮件列表
     * @param EmailRequest $request
     * @return JsonResponse
     */
    public function index(EmailRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->emailService->getConfigList($data);
        return $this->success($result, '获取邮件列表成功');
    }

    /**
     * 获取邮件详情
     * @param EmailRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function show(EmailRequest $request, int $id): JsonResponse
    {
        $result = $this->emailService->getConfigInfo($id);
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
        $result = $this->emailService->sendEmail($data);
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
        $result = $this->emailService->createTemplate($data);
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
        $result = $this->emailService->updateTemplate($data);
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
        $this->emailService->deleteTemplate($data);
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
        $result = $this->emailService->getTemplateList($data);
        return $this->success($result, '获取模板列表成功');
    }

    /**
     * 获取邮件配置
     * @param EmailRequest $request
     * @return JsonResponse
     */
    public function getConfig(EmailRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->emailService->getConfig($data);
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
        $result = $this->emailService->updateConfig($data);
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
        $result = $this->emailService->testEmail($data);
        return $this->success($result, '邮件测试成功');
    }
}
