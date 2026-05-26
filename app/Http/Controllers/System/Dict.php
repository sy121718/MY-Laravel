<?php
declare(strict_types=1);

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Service\Dict as DictService;
use App\Http\Requests\DictRequest;
use Illuminate\Http\JsonResponse;

/**
 * 数据字典控制器
 */
class Dict extends Controller
{
    /**
     * 获取字典列表（树形）
     */
    public function getTreeList(DictRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(DictService\GetTreeList::class)->handle($data);
        return $this->success($result, '获取列表成功');
    }

    /**
     * 获取字典详情
     */
    public function show(DictRequest $request, int $id): JsonResponse
    {
        $result = app(DictService\GetInfo::class)->handle($id);
        return $this->success($result, '获取详情成功');
    }

    /**
     * 获取字典项列表
     */
    public function getItems(DictRequest $request, int $dict_id): JsonResponse
    {
        $result = app(DictService\GetItems::class)->handle($dict_id);
        return $this->success($result, '获取字典项成功');
    }

    /**
     * 创建字典
     */
    public function create(DictRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(DictService\Create::class)->handle($data);
        return $this->success($result, '创建成功');
    }

    /**
     * 更新字典（POST请求，ID在请求体中）
     */
    public function update(DictRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(DictService\Update::class)->handle((int)$data['id'], $data);
        return $this->success($result, '更新成功');
    }

    /**
     * 删除字典（POST请求，ID在请求体中）
     */
    public function delete(DictRequest $request): JsonResponse
    {
        $data = $request->validated();
        app(DictService\Delete::class)->handle((int)$data['id']);
        return $this->success([], '删除成功');
    }
}
