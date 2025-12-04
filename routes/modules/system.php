<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\System\Config;
use App\Http\Controllers\System\Department;
use App\Http\Controllers\System\Manage;
use App\Http\Controllers\System\Position;
use App\Http\Controllers\System\Role;
use App\Http\Controllers\System\Menu;
use App\Http\Controllers\System\Permission;
use App\Http\Controllers\System\Session;

// 测试路由
Route::get('/test', function() {
    return response()->json(['message' => 'Test route works']);
});

// 不需要认证的路由
Route::prefix('System')->group(function () {
    // 登录相关（不需要认证）
    Route::post('/manage/login', [Manage::class, 'login']);
    Route::get('/manage/captcha', [Manage::class, 'captcha']);
});

// 系统管理模块路由组（需要认证 + 权限验证）
Route::prefix('System')->middleware(['jwt', 'permission'])->group(function () {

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

    // 部门管理路由组
    Route::prefix('department')->group(function () {
        Route::get('/', [Department::class, 'index']);
        Route::get('/tree', [Department::class, 'getTreeList']);
        Route::get('/{id}', [Department::class, 'show']);
        Route::post('/create', [Department::class, 'create']);
        Route::post('/update', [Department::class, 'update']);
        Route::post('/delete', [Department::class, 'delete']);
        Route::post('/batchDelete', [Department::class, 'batchDelete']);
        Route::get('/options', [Department::class, 'getOptions']);
    });

    // 管理员管理路由组
    Route::prefix('manage')->group(function () {
        // 认证相关（必须放在最前面，避免被 /{id} 匹配）
        Route::get('/logout', [Manage::class, 'logout']);                 // 退出登录
        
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
        Route::post('/grantPermission', [Manage::class, 'grantPermission']); // 赋予权限
        Route::post('/revokePermission', [Manage::class, 'revokePermission']); // 回收权限
        Route::get('/permissions/{staff_id}', [Manage::class, 'getPermissions']); // 获取管理员权限
        
        // 部门和岗位管理
        Route::post('/assignDepartment', [Manage::class, 'assignDepartment']); // 分配部门
        Route::post('/removeDepartment', [Manage::class, 'removeDepartment']); // 移除部门关联
        Route::post('/assignPositions', [Manage::class, 'assignPositions']); // 分配岗位
        Route::post('/removePosition', [Manage::class, 'removePosition']);   // 移除岗位
        
        // 管理员完整信息
        Route::post('/fullInfo', [Manage::class, 'getAdminFullInfo']);     // 获取管理员完整信息
        
        // 邮箱配置相关
        Route::post('/emailConfig', [Manage::class, 'emailConfig']);       // 邮箱配置
        Route::post('/emailEdit', [Manage::class, 'emailEdit']);           // 编辑邮箱配置
        Route::post('/emailDelete', [Manage::class, 'emailDelete']);       // 删除邮箱配置
        Route::get('/{id}', [Manage::class, 'show'])->where('id', '[0-9]+');  // 管理员详情（通配路由放最后，限制id为数字）

    });

    // 岗位管理路由组
    Route::prefix('position')->group(function () {
        Route::get('/', [Position::class, 'index']);
        Route::get('/list', [Position::class, 'getList']);
        Route::get('/{id}', [Position::class, 'show']);
        Route::post('/info', [Position::class, 'getInfo']);
        Route::post('/create', [Position::class, 'create']);
        Route::post('/update', [Position::class, 'update']);
        Route::post('/batchDelete', [Position::class, 'batchDelete']);
        Route::get('/options', [Position::class, 'getOptions']);
        Route::post('/byDept', [Position::class, 'getPositionsByDept']);
        Route::post('/assignToAdmin', [Position::class, 'assignPositionsToAdmin']);
        Route::post('/removeFromAdmin', [Position::class, 'removePositionFromAdmin']);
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

});
