<?php

use Illuminate\Support\Facades\Route;
use App\Services\System\demo\Controllers\MenuController;
use App\Services\System\demo\Requests\MenuRequest;

// DDD架构演示路由组 - 展示完整的DDD调用流程
Route::prefix('System/demo')->middleware(['jwt', 'permission'])->group(function () {

    // 菜单管理演示路由组
    Route::prefix('menu')->group(function () {

        // 具体路由放在前面，避免被 /{id} 通配路由匹配

        /**
         * 获取菜单树状列表
         *
         * 演示了：
         * 1. FormRequest 验证查询参数
         * 2. Service 返回 MenuTreeDTO
         * 3. Controller 处理 DTO 并返回前端格式
         *
         * 请求示例：GET /api/System/demo/menu/tree?menu_name=用户&type=2
         */
        Route::get('/tree', [MenuController::class, 'getTreeList'])
            ->name('system.demo.menu.tree');

        /**
         * 创建菜单
         *
         * 演示了：
         * 1. FormRequest 验证创建数据
         * 2. Service 返回 MenuDTO
         * 3. 事务处理和异常处理
         *
         * 请求示例：POST /api/System/demo/menu/create
         * {
         *   "menu_code": "user_mgmt",
         *   "menu_name": "用户管理",
         *   "type": 2,
         *   "parent_id": 1
         * }
         */
        Route::post('/create', [MenuController::class, 'create'])
            ->name('system.demo.menu.create');

        /**
         * 更新菜单
         *
         * 演示了：
         * 1. FormRequest 验证更新数据
         * 2. Service 处理复杂业务逻辑
         * 3. 权限关联处理
         *
         * 请求示例：POST /api/System/demo/menu/update
         * {
         *   "id": 1,
         *   "menu_name": "用户管理中心",
         *   "permission_ids": [1, 2, 3]
         * }
         */
        Route::post('/update', [MenuController::class, 'update'])
            ->name('system.demo.menu.update');

        /**
         * 批量删除菜单
         *
         * 演示了：
         * 1. Service 返回 BatchDeleteResultDTO
         * 2. 复杂业务结果的处理
         * 3. 部分成功的处理逻辑
         *
         * 请求示例：POST /api/System/demo/menu/batchDelete
         * {
         *   "ids": [1, 2, 3, 4, 5]
         * }
         */
        Route::post('/batchDelete', [MenuController::class, 'batchDelete'])
            ->name('system.demo.menu.batchDelete');

        /**
         * 移除菜单权限关联
         *
         * 演示了：
         * 1. 简单布尔值的处理
         * 2. Service 直接操作 Repository
         *
         * 请求示例：POST /api/System/demo/menu/removePermission
         * {
         *   "menu_id": 1,
         *   "permission_id": 5
         * }
         */
        Route::post('/removePermission', [MenuController::class, 'removePermission'])
            ->name('system.demo.menu.removePermission');

        /**
         * 获取菜单详情
         *
         * 演示了：
         * 1. 路由参数验证
         * 2. Service 返回单个 DTO
         * 3. 关联数据的加载
         *
         * 请求示例：GET /api/System/demo/menu/1
         */
        Route::get('/{id}', [MenuController::class, 'show'])
            ->where('id', '[0-9]+')
            ->name('system.demo.menu.show');

        /**
         * 向后兼容的列表接口
         *
         * 演示了：
         * 1. Service 提供向后兼容方法
         * 2. DTO 和数组的区别
         * 3. 渐进式重构的可能性
         *
         * 请求示例：GET /api/System/demo/menu/list-as-array
         */
        Route::get('/list-as-array', [MenuController::class, 'getListAsArray'])
            ->name('system.demo.menu.list.array');

        /**
         * DTO 类型演示接口
         *
         * 演示了不同 DTO 类型的差异
         * 仅用于学习和演示
         */
        Route::get('/demo-dto-types', [MenuController::class, 'demoDTOTypes'])
            ->name('system.demo.menu.demo.dto');
    });

    /**
     * DDD架构说明接口
     *
     * 返回完整的架构说明和使用示例
     */
    Route::get('/architecture-info', function() {
        return success('DDD架构演示说明', [
            'description' => '这是一个DDD架构的完整演示，展示了从Controller到Service到DTO的完整调用流程',
            'architecture' => [
                'Controller' => '负责接收HTTP请求，调用Service，返回HTTP响应',
                'FormRequest' => '负责数据验证和字段转换，实现前后端字段解耦',
                'Service' => '负责业务逻辑协调，调用Action和Repository',
                'Action' => '负责单一的业务操作，如CreateMenuAction',
                'Processor' => '负责复杂的业务逻辑处理，如MenuValidationProcessor',
                'Repository' => '负责数据访问抽象，封装数据库操作',
                'DTO' => '负责数据传输和格式转换，实现前后端数据解耦'
            ],
            'endpoints' => [
                'GET /tree' => '获取菜单树 - 演示MenuTreeDTO的使用',
                'GET /{id}' => '获取菜单详情 - 演示MenuDTO的使用',
                'POST /create' => '创建菜单 - 演示事务处理和DTO返回',
                'POST /update' => '更新菜单 - 演示复杂业务逻辑和权限处理',
                'POST /batchDelete' => '批量删除 - 演示BatchDeleteResultDTO的使用',
                'POST /removePermission' => '移除权限 - 演示简单布尔值返回',
                'GET /list-as-array' => '向后兼容接口 - 演示数组返回格式',
                'GET /demo-dto-types' => 'DTO类型演示 - 展示不同DTO的区别'
            ],
            'key_benefits' => [
                '职责分离' => '每个类都有明确的单一职责',
                '易于测试' => '每个组件可以独立测试',
                '类型安全' => 'DTO提供强类型约束',
                '字段解耦' => '前后端可以使用不同的字段命名',
                '易于扩展' => '新增功能只需要新增对应的Action或Processor',
                '代码复用' => 'Action和Processor可以在不同地方复用'
            ]
        ]);
    })->name('system.demo.architecture.info');

});