<?php
declare(strict_types=1);

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Service\CronJob as CronJobService;
use App\Http\Requests\CronJobRequest;
use Illuminate\Http\JsonResponse;

/**
 * 定时任务控制器
 */
class CronJob extends Controller
{
    /**
     * 获取任务列表
     */
    public function index(CronJobRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(CronJobService\GetList::class)->handle($data);
        return $this->success($result, '获取列表成功');
    }

    /**
     * 获取任务详情
     */
    public function show(CronJobRequest $request, int $id): JsonResponse
    {
        $result = app(CronJobService\GetInfo::class)->handle($id);
        return $this->success($result, '获取详情成功');
    }

    /**
     * 创建任务
     */
    public function create(CronJobRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(CronJobService\Create::class)->handle($data);
        return $this->success($result, '创建成功');
    }

    /**
     * 更新任务
     */
    public function update(CronJobRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(CronJobService\Update::class)->handle((int)$data['id'], $data);
        return $this->success($result, '更新成功');
    }

    /**
     * 删除任务
     */
    public function delete(CronJobRequest $request): JsonResponse
    {
        $data = $request->validated();
        app(CronJobService\Delete::class)->handle((int)$data['id']);
        return $this->success([], '删除成功');
    }

    /**
     * 立即执行任务
     */
    public function run(CronJobRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(CronJobService\Run::class)->handle((int)$data['id']);
        return $this->success($result, '执行完成');
    }

    /**
     * 批量更新任务状态
     */
    public function batchUpdate(CronJobRequest $request): JsonResponse
    {
        $data = $request->validated();
        $ids = $data['ids'] ?? [];
        unset($data['ids']);
        $count = app(CronJobService\BatchUpdate::class)->handle($ids, $data);
        return $this->success(['count' => $count], "批量更新成功，共更新{$count}条");
    }
}
