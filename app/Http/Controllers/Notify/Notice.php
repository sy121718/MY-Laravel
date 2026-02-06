<?php
declare(strict_types=1);

namespace App\Http\Controllers\Notify;

use App\Http\Controllers\Controller;
use App\Domains\System\Notice as NoticeAction;
use App\Http\Requests\NoticeRequest;
use Illuminate\Http\JsonResponse;

/**
 * 通知管理控制器 - PHP8+ 现代化版本
 */
class Notice extends Controller
{
    /**
     * 获取通知列表
     * @param NoticeRequest $request
     * @return JsonResponse
     */
    public function index(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(NoticeAction\GetList::class)->handle($data);
        return $this->success($result, '获取通知列表成功');
    }

    /**
     * 获取通知详情
     * TODO: 需要创建 NoticeAction\GetInfo Action
     * @param NoticeRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function show(NoticeRequest $request, int $id): JsonResponse
    {
        // 暂时使用 Model 直接查询，等待创建 GetInfo Action
        $result = \App\Models\Notice\NoticeModel::with(['creator', 'updater', 'targets'])->find($id);
        !$result && paramError('通知不存在');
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
        $result = app(NoticeAction\Create::class)->handle($data);
        return $this->success(['id' => $result], '创建通知成功');
    }

    /**
     * 更新通知
     * @param NoticeRequest $request
     * @return JsonResponse
     */
    public function update(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(NoticeAction\Update::class)->handle($data);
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
        app(NoticeAction\Delete::class)->handle($data['id']);
        return $this->success(null, '删除通知成功');
    }

    /**
     * 批量删除通知
     * TODO: 需要创建 NoticeAction\BatchDelete Action
     * @param NoticeRequest $request
     * @return JsonResponse
     */
    public function batchDelete(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $ids = $data['ids'] ?? [];
        $count = 0;
        foreach ($ids as $id) {
            try {
                app(NoticeAction\Delete::class)->handle($id);
                $count++;
            } catch (\Exception $e) {
                // skip
            }
        }
        return $this->success(['count' => $count], "批量删除 {$count} 条通知成功");
    }

    /**
     * 获取我的通知
     * @param NoticeRequest $request
     * @return JsonResponse
     */
    public function getMyNotices(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['user_id'] = currentUser('id');
        $result = app(NoticeAction\GetUserNotices::class)->handle($data);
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
        $data['user_id'] = currentUser('id');
        $result = app(NoticeAction\MarkRead::class)->handle($data);
        return $this->success($result, '标记已读成功');
    }

    /**
     * 标记全部为已读
     * TODO: 需要创建 NoticeAction\MarkAllRead Action
     * @param NoticeRequest $request
     * @return JsonResponse
     */
    public function markAllAsRead(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $userId = currentUser('id');
        // 暂时直接操作，等待创建 MarkAllRead Action
        $noticeIds = \App\Models\Notice\NoticeModel::where('status', 1)
            ->where('expire_time', '>', now()->timestamp * 1000)
            ->pluck('id')
            ->toArray();

        $count = 0;
        foreach ($noticeIds as $noticeId) {
            try {
                app(NoticeAction\MarkRead::class)->handle(['notice_id' => $noticeId, 'user_id' => $userId]);
                $count++;
            } catch (\Exception $e) {
                // skip
            }
        }
        return $this->success(['count' => $count], "标记 {$count} 条通知为已读");
    }

    /**
     * 获取未读数量
     * @param NoticeRequest $request
     * @return JsonResponse
     */
    public function getUnreadCount(NoticeRequest $request): JsonResponse
    {
        $userId = currentUser('id');
        $result = app(NoticeAction\GetUnreadCount::class)->handle($userId);
        return $this->success(['count' => $result], '获取未读数量成功');
    }

    /**
     * 发布通知
     * @param NoticeRequest $request
     * @return JsonResponse
     */
    public function publish(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(NoticeAction\Publish::class)->handle($data);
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
        $result = app(NoticeAction\Withdraw::class)->handle($data['id']);
        return $this->success($result, '取消发布成功');
    }

    /**
     * 获取通知统计
     * @param NoticeRequest $request
     * @return JsonResponse
     */
    public function statistics(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(NoticeAction\GetStatistics::class)->handle($data);
        return $this->success($result, '获取通知统计成功');
    }
}
