<?php
declare(strict_types=1);

namespace App\Http\Controllers\Notify;

use App\Http\Controllers\Controller;
use App\Services\Notify\NoticeService;
use App\Http\Requests\NoticeRequest;
use Illuminate\Http\JsonResponse;

/**
 * 通知管理控制器 - PHP8+ 现代化版本
 */
class Notice extends Controller
{
    public function __construct(
        protected NoticeService $noticeService,
    ) {}

    /**
     * 获取通知列表
     * @param NoticeRequest $request
     * @return JsonResponse
     */
    public function index(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->noticeService->getList($data);
        return $this->success($result, '获取通知列表成功');
    }

    /**
     * 获取通知详情
     * @param NoticeRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function show(NoticeRequest $request, int $id): JsonResponse
    {
        $result = $this->noticeService->getInfo($id);
        return $this->success($result, '获取通知详情成功');
    }

    /**
     * 创建通知
     * @param NoticeRequest $request
     * @return JsonResponse
     */
    public function create(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->noticeService->create($data);
        return $this->success($result, '创建通知成功');
    }

    /**
     * 更新通知
     * @param NoticeRequest $request
     * @return JsonResponse
     */
    public function update(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->noticeService->update($data);
        return $this->success($result, '更新通知成功');
    }

    /**
     * 删除通知
     * @param NoticeRequest $request
     * @return JsonResponse
     */
    public function delete(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $this->noticeService->delete($data);
        return $this->success(null, '删除通知成功');
    }

    /**
     * 批量删除通知
     * @param NoticeRequest $request
     * @return JsonResponse
     */
    public function batchDelete(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->noticeService->batchDelete($data);
        return $this->success($result, '批量删除通知成功');
    }

    /**
     * 获取我的通知
     * @param NoticeRequest $request
     * @return JsonResponse
     */
    public function getMyNotices(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->noticeService->getUserNotices($data);
        return $this->success($result, '获取我的通知成功');
    }

    /**
     * 标记为已读
     * @param NoticeRequest $request
     * @return JsonResponse
     */
    public function markAsRead(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->noticeService->markRead($data);
        return $this->success($result, '标记已读成功');
    }

    /**
     * 标记全部为已读
     * @param NoticeRequest $request
     * @return JsonResponse
     */
    public function markAllAsRead(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->noticeService->markAllAsRead($data);
        return $this->success($result, '标记全部已读成功');
    }

    /**
     * 获取未读数量
     * @param NoticeRequest $request
     * @return JsonResponse
     */
    public function getUnreadCount(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->noticeService->getUnreadCount($data);
        return $this->success($result, '获取未读数量成功');
    }

    /**
     * 发布通知
     * @param NoticeRequest $request
     * @return JsonResponse
     */
    public function publish(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->noticeService->publish($data);
        return $this->success($result, '发布通知成功');
    }

    /**
     * 取消发布通知
     * @param NoticeRequest $request
     * @return JsonResponse
     */
    public function unpublish(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->noticeService->withdraw($data);
        return $this->success($result, '取消发布成功');
    }
}
