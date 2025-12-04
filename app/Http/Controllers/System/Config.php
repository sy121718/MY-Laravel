<?php
declare(strict_types=1);

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Services\System\ConfigService;
use App\Http\Requests\ConfigRequest;
use Illuminate\Http\JsonResponse;

/**
 * 系统配置控制器 - PHP8+ 现代化版本
 */
class Config extends Controller
{
    public function __construct(
        protected ConfigService $configService,
    ) {}

    /**
     * 配置列表 - RESTful风格
     * @param ConfigRequest $request
     * @return JsonResponse
     */
    public function index(ConfigRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->configService->getList($data);
        return $this->success($result, '获取配置列表成功');
    }

    /**
     * 获取配置详情 - RESTful风格，路径参数
     * @param ConfigRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function show(ConfigRequest $request, int $id): JsonResponse
    {
        $result = $this->configService->getInfo($id);
        return $this->success($result, '获取配置详情成功');
    }

    /**
     * 创建配置 - RESTful风格
     * @param ConfigRequest $request
     * @return JsonResponse
     */
    public function create(ConfigRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->configService->create($data);
        return $this->success($result, '创建配置成功');
    }

    /**
     * 更新配置 - POST请求，ID在请求体中
     * @param ConfigRequest $request
     * @return JsonResponse
     */
    public function update(ConfigRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->configService->update($data);
        return $this->success($result, '更新配置成功');
    }

    /**
     * 删除配置 - POST请求，ID在请求体中
     * @param ConfigRequest $request
     * @return JsonResponse
     */
    public function delete(ConfigRequest $request): JsonResponse
    {
        $data = $request->validated();
        $this->configService->delete($data['id']);
        return $this->success(null, '删除配置成功');
    }

    /**
     * 按分组获取配置 - GET请求
     * @param ConfigRequest $request
     * @return JsonResponse
     */
    public function getByGroup(ConfigRequest $request): JsonResponse
    {
        $data = $request->validated();
        $groupName = $data['group_name'] ?? 'System';
        $result = $this->configService->getByGroup($groupName);
        return $this->success($result, '获取分组配置成功');
    }

    /**
     * 刷新配置缓存 - POST请求
     * @param ConfigRequest $request
     * @return JsonResponse
     */
    public function refresh(ConfigRequest $request): JsonResponse
    {
        $result = $this->configService->refresh();
        return $this->success($result, '刷新配置缓存成功');
    }
}
