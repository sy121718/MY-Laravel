<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\System\Config;
use App\Http\Controllers\System\CronJob;
use App\Http\Controllers\System\Dict;
use App\Http\Controllers\System\Manage;
use App\Http\Controllers\System\Notice;
use App\Http\Controllers\System\Role;
use App\Http\Controllers\System\Menu;
use App\Http\Controllers\System\Permission;
use App\Http\Controllers\System\Session;
use App\Http\Controllers\System\IpBlacklist;

// 测试路由
Route::get('/test', function() {
    return response()->json(['message' => 'Test route works']);
});

// 不需要认证的路由
Route::prefix('System')->group(function () {
    // 登录相关（不需要认证）
    Route::post('/manage/login', [Manage::class, 'login']);
    Route::get('/manage/captcha', [Manage::class, 'captcha']);
    Route::get('/manage/logout', [Manage::class, 'logout']);      // 退出登录
});

// 系统管理模块路由组（需要认证 + 权限验证）
Route::prefix('System')
    ->middleware(['jwt.auth', 'permission'])
    ->group(function () {

    // 系统配置路由组
    Route::prefix('config')->group(function () {
        Route::get('/', [Config::class, 'index']);
        Route::get('/{id}', [Config::class, 'show']);
        Route::post('/create', [Config::class, 'create']);
        Route::post('/update', [Config::class, 'update']);
        Route::post('/delete', [Config::class, 'delete']);
        Route::get('/group/{groupName}', [Config::class, 'getByGroup']);
        Route::post('/refresh', [Config::class, 'refresh']);
    });

    // 管理员管理路由组
    Route::prefix('manage')->group(function () {
        // 基础CRUD
        Route::get('/', [Manage::class, 'index']);                          // 管理员列表
        Route::get('/all', [Manage::class, 'getAllAdmins']);               // 获取全部管理员-用户其他地方的用户操作做下拉
        Route::get('/menu', [Manage::class, 'ManageMenu']);                // 获取管理员菜单（必须在/{id}之前）
        Route::post('/create', [Manage::class, 'create']);                 // 创建管理员
        Route::post('/update', [Manage::class, 'update']);                 // 更新管理员
        Route::post('/delete', [Manage::class, 'delete']);                 // 删除管理员
        
        // 个人信息
        Route::get('/profile', [Manage::class, 'getProfile']);             // 查看个人信息
        Route::post('/profile', [Manage::class, 'updateProfile']);         // 修改个人信息
        Route::post('/uploadAvatar', [Manage::class, 'uploadAvatar']);     // 上传头像
        Route::post('/changePassword', [Manage::class, 'changePassword']); // 修改密码
        Route::post('/resetPassword', [Manage::class, 'resetPassword']);   // 重置密码
        
        // 管理员状态管理
        Route::post('/ban', [Manage::class, 'banAdmin']);                  // 封禁管理员
        Route::post('/unban', [Manage::class, 'unbanAdmin']);              // 解封管理员
        Route::post('/forceLogout', [Manage::class, 'forceLogout']);       // 强制下线管理员
        Route::post('/resetFailureCount', [Manage::class, 'resetFailureCount']); // 重置登录失败次数
        Route::post('/kickUser', [Manage::class, 'kickUser']);             // 踢用户下线
        
        // 角色和权限管理
        Route::post('/assignRoles', [Manage::class, 'assignAdminRoles']);  // 分配角色
        Route::post('/removeRole', [Manage::class, 'removeRole']);         // 移除角色
        Route::get('/permissions/{staff_id}', [Manage::class, 'getPermissions']); // 获取管理员权限

        // 管理员完整信息
        Route::post('/fullInfo', [Manage::class, 'getAdminFullInfo']);     // 获取管理员完整信息
        
        // 邮箱配置相关
        Route::post('/emailConfig', [Manage::class, 'emailConfig']);       // 邮箱配置
        Route::post('/emailEdit', [Manage::class, 'emailEdit']);           // 编辑邮箱配置
        Route::post('/emailDelete', [Manage::class, 'emailDelete']);       // 删除邮箱配置
        Route::get('/{id}', [Manage::class, 'show'])->where('id', '[0-9]+');  // 管理员详情（通配路由放最后，限制id为数字）

    });

    // 角色管理路由组
    Route::prefix('role')->group(function () {
        Route::get('/list', [Role::class, 'index']);
        Route::get('/allRoles', [Role::class, 'allRoles']);
        Route::get('/options', [Role::class, 'getOptions']);
        Route::get('/info/{id}', [Role::class, 'show']);
        Route::post('/create', [Role::class, 'create']);
        Route::post('/update', [Role::class, 'update']);
        Route::post('/batchDelete', [Role::class, 'batchDelete']);
        Route::post('/removeMenu', [Role::class, 'removeMenu']);
        Route::post('/assignToAdmin', [Role::class, 'assignRolesToAdmin']);
        Route::post('/removeFromAdmin', [Role::class, 'removeRoleFromAdmin']);
    });

    // 菜单管理路由组
    Route::prefix('menu')->group(function () {
        // 具体路由放在前面，避免被 /{id} 通配路由匹配
        Route::get('/tree', [Menu::class, 'getTreeList']);
        Route::post('/create', [Menu::class, 'create']);
        Route::post('/update', [Menu::class, 'update']);
        Route::post('/batchDelete', [Menu::class, 'batchDelete']);
        Route::post('/removePermission', [Menu::class, 'removePermission']);
        // 通配路由放在最后
        Route::get('/{id}', [Menu::class, 'show']);
    });

    // 权限管理路由组
    Route::prefix('permission')->group(function () {
        // 具体路由放在前面，避免被 /{id} 通配路由匹配
        Route::get('/', [Permission::class, 'index']);
        Route::get('/tree', [Permission::class, 'getTreeList']);
        Route::get('/options', [Permission::class, 'getOptions']);
        Route::post('/info', [Permission::class, 'getInfo']);
        Route::post('/create', [Permission::class, 'create']);
        Route::post('/update', [Permission::class, 'update']);
        Route::post('/batchCreate', [Permission::class, 'batchCreate']);
        Route::post('/batchUpdate', [Permission::class, 'batchUpdate']);
        Route::post('/batchDelete', [Permission::class, 'batchDelete']);
        // 通配路由放在最后
        Route::get('/{id}', [Permission::class, 'show']);
    });

    // 字典管理路由组
    Route::prefix('dict')->group(function () {
        // 具体路由放在前面，避免被 /{id} 通配路由匹配
        Route::get('/', [Dict::class, 'getTreeList']);
        Route::get('/tree', [Dict::class, 'getTreeList']);
        Route::get('/items/{dict_id}', [Dict::class, 'getItems'])->where('dict_id', '[0-9]+');
        Route::post('/create', [Dict::class, 'create']);
        Route::post('/update', [Dict::class, 'update']);
        Route::post('/delete', [Dict::class, 'delete']);
        // 通配路由放在最后
        Route::get('/{id}', [Dict::class, 'show']);
    });

    // 附件管理路由组（包含文件分类）
    Route::prefix('attachment')->group(function () {
        Route::get('/', [Attachment::class, 'index']);
        Route::post('/upload', [Attachment::class, 'upload']);
        Route::post('/update', [Attachment::class, 'update']);
        Route::post('/delete', [Attachment::class, 'delete']);
        Route::get('/{id}', [Attachment::class, 'show']);
    });

    // 会话管理路由组
    Route::prefix('session')->group(function () {
        Route::get('/', [Session::class, 'index']);
        Route::get('/list', [Session::class, 'getList']);
        Route::get('/{id}', [Session::class, 'show']);
        Route::post('/info', [Session::class, 'getInfo']);
        Route::post('/create', [Session::class, 'create']);
        Route::post('/update', [Session::class, 'update']);
        Route::post('/batchDelete', [Session::class, 'batchDelete']);
        Route::post('/kickOut', [Session::class, 'kickOut']);
        Route::post('/batchKickOut', [Session::class, 'batchKickOut']);
        Route::get('/current', [Session::class, 'getCurrentSession']);
        Route::get('/mySessions', [Session::class, 'getMySessions']);
        Route::post('/refresh', [Session::class, 'refresh']);
    });

    // 定时任务路由组
    Route::prefix('cronJob')->group(function () {
        Route::get('/', [CronJob::class, 'index']);
        Route::post('/create', [CronJob::class, 'create']);
        Route::post('/update', [CronJob::class, 'update']);
        Route::post('/delete', [CronJob::class, 'delete']);
        Route::post('/run', [CronJob::class, 'run']);           // 立即执行任务
        Route::post('/batchUpdate', [CronJob::class, 'batchUpdate']); // 批量更新
        Route::get('/{id}', [CronJob::class, 'show']);
    });

    // 通知管理路由组
    Route::prefix('notice')->group(function () {
        Route::get('/', [Notice::class, 'getList']);                // 获取通知列表
        Route::get('/getInfo', [Notice::class, 'getInfo']);          // 获取通知详情
        Route::get('/getUnreadCount', [Notice::class, 'getUnreadCount']); // 获取未读数量
        Route::get('/getStatistics', [Notice::class, 'getStatistics']); // 获取通知统计
        Route::post('/create', [Notice::class, 'create']);           // 创建通知
        Route::post('/update', [Notice::class, 'update']);           // 更新通知
        Route::post('/publish', [Notice::class, 'publish']);         // 发布通知
        Route::post('/withdraw', [Notice::class, 'withdraw']);       // 撤回通知
        Route::post('/delete', [Notice::class, 'delete']);           // 删除通知
        Route::post('/batchDelete', [Notice::class, 'batchDelete']);  // 批量删除
        Route::post('/markRead', [Notice::class, 'markRead']);       // 标记已读
        Route::post('/deleteRead', [Notice::class, 'deleteRead']);   // 删除已读记录
        Route::post('/setTargets', [Notice::class, 'setTargets']);   // 设置通知目标
    });

    // IP 拉黑管理路由组
    Route::prefix('ipBlacklist')->group(function () {
        Route::get('/', [IpBlacklist::class, 'index']);          // 获取拉黑列表
        Route::post('/ban', [IpBlacklist::class, 'ban']);       // 拉黑 IP
        Route::post('/unban', [IpBlacklist::class, 'unban']);   // 解除拉黑
        Route::post('/batchUnban', [IpBlacklist::class, 'batchUnban']); // 批量解除拉黑
        Route::post('/check', [IpBlacklist::class, 'check']);   // 检查 IP 是否被拉黑
    });

});
