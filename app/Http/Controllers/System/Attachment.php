<?php
declare(strict_types=1);

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Service\Attachment as AttachmentService;
use App\Http\Requests\AttachmentRequest;
use Illuminate\Http\JsonResponse;

/**
 * 附件控制器
 */
class Attachment extends Controller
{
    /**
     * 获取附件列表
     */
    public function index(AttachmentRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(AttachmentService\GetList::class)->handle($data);
        return $this->success($result, '获取列表成功');
    }

    /**
     * 获取附件详情
     */
    public function show(AttachmentRequest $request, int $id): JsonResponse
    {
        $result = app(AttachmentService\GetInfo::class)->handle($id);
        return $this->success($result, '获取详情成功');
    }

    /**
     * 上传附件
     */
    public function upload(AttachmentRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(AttachmentService\Upload::class)->handle($data);
        return $this->success($result, '上传成功');
    }

    /**
     * 更新附件
     */
    public function update(AttachmentRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(AttachmentService\Update::class)->handle((int)$data['id'], $data);
        return $this->success($result, '更新成功');
    }

    /**
     * 删除附件
     */
    public function delete(AttachmentRequest $request): JsonResponse
    {
        $data = $request->validated();
        app(AttachmentService\Delete::class)->handle((int)$data['id']);
        return $this->success([], '删除成功');
    }
}
