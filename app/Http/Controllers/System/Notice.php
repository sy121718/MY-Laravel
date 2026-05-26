<?php

declare(strict_types=1);

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Http\Requests\NoticeRequest;
use App\Service\Notice as NoticeService;
use Illuminate\Http\JsonResponse;

/**
 * 通知管理控制器
 */
class Notice extends Controller
{
    /**
     * 获取通知列表
     */
    public function getList(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(NoticeService\GetList::class)->handle($data);
        return $this->success($result, '获取列表成功');
    }

    /**
     * 获取通知详情
     */
    public function getInfo(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(NoticeService\GetUserNotices::class)->handle($data['id'] ?? 0);
        return $this->success($result, '获取详情成功');
    }

    /**
     * 获取未读通知数量
     */
    public function getUnreadCount(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(NoticeService\GetUnreadCount::class)->handle();
        return $this->success($result, '获取未读数量成功');
    }

    /**
     * 创建通知
     */
    public function create(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(NoticeService\Create::class)->handle($data);
        return $this->success($result, '创建通知成功');
    }

    /**
     * 更新通知
     */
    public function update(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(NoticeService\Update::class)->handle($data);
        return $this->success($result, '更新通知成功');
    }

    /**
     * 发布通知
     */
    public function publish(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        app(NoticeService\Publish::class)->handle($data['id']);
        return $this->success([], '发布通知成功');
    }

    /**
     * 撤回通知
     */
    public function withdraw(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        app(NoticeService\Withdraw::class)->handle($data['id']);
        return $this->success([], '撤回通知成功');
    }

    /**
     * 删除通知
     */
    public function delete(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        app(NoticeService\Delete::class)->handle($data['id']);
        return $this->success([], '删除通知成功');
    }

    /**
     * 批量删除通知
     */
    public function batchDelete(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $count = app(NoticeService\Delete::class)->batchHandle($data['ids'] ?? []);
        return $this->success(['count' => $count], "批量删除成功，共删除{$count}条");
    }

    /**
     * 标记已读
     */
    public function markRead(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        app(NoticeService\MarkRead::class)->handle($data['notice_id'] ?? 0);
        return $this->success([], '标记已读成功');
    }

    /**
     * 删除已读记录
     */
    public function deleteRead(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        app(NoticeService\MarkRead::class)->deleteHandle($data['notice_id'] ?? 0);
        return $this->success([], '删除已读记录成功');
    }

    /**
     * 设置通知目标
     */
    public function setTargets(NoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        app(NoticeService\SetTargets::class)->handle($data);
        return $this->success([], '设置目标成功');
    }

    /**
     * 获取通知统计
     */
    public function getStatistics(NoticeRequest $request): JsonResponse
    {
        $result = app(NoticeService\GetStatistics::class)->handle();
        return $this->success($result, '获取统计成功');
    }
}
