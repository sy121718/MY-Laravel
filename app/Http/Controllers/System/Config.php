<?php
declare(strict_types=1);

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Service\Config as ConfigService;
use App\Http\Requests\ConfigRequest;
use Illuminate\Http\JsonResponse;

/**
 * 系统配置控制器 - PHP 8+ 简化版
 * 像导入包一样使用 Config 模块
 */
class Config extends Controller
{
    /**
     * 获取配置列表
     */
    public function index(ConfigRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(ConfigService\GetList::class)->handle($data);
        return $this->success($result, '获取列表成功');
    }

    /**
     * 获取配置详情
     */
    public function show(ConfigRequest $request, int $id): JsonResponse
    {
        $result = app(ConfigService\GetInfo::class)->handle($id);
        return $this->success($result, '获取详情成功');
    }

    /**
     * 按分组键获取配置
     */
    public function getByGroup(ConfigRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(ConfigService\GetByGroupKey::class)->handle($data['group_key']);
        return $this->success($result, '获取配置成功');
    }

    /**
     * 创建配置
     */
    public function create(ConfigRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(ConfigService\Create::class)->handle($data);
        return $this->success($result, '创建成功');
    }

    /**
     * 更新配置
     */
    public function update(ConfigRequest $request, int $id): JsonResponse
    {
        $data = $request->validated();
        $result = app(ConfigService\Update::class)->handle($id, $data);
        return $this->success($result, '更新成功');
    }

    /**
     * 删除配置
     */
    public function destroy(ConfigRequest $request, int $id): JsonResponse
    {
        app(ConfigService\Delete::class)->handle($id);
        return $this->success([], '删除成功');
    }
}
