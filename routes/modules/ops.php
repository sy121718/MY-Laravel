<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Ops\Log;
use App\Http\Controllers\Ops\BackupController;
use App\Http\Controllers\Ops\CronJobController;

// 运维模块路由组（需要认证 + 权限验证）
Route::prefix('ops')->middleware(['jwt', 'permission'])->group(function () {

    // 日志管理路由组
    Route::prefix('log')->group(function () {
        // 登录日志
        Route::get('/login', [Log::class, 'getLoginLogList']);

        // 登录尝试日志
        Route::get('/loginAttempt', [Log::class, 'getLoginAttemptLogList']);

        // 操作日志
        Route::get('/operation', [Log::class, 'getOperationLogList']);

        // 敏感操作日志
        Route::get('/sensitive', [Log::class, 'getSensitiveLogList']);

        // 密码重置日志
        Route::get('/passwordReset', [Log::class, 'getPasswordResetLogList']);

        // 用户安全日志
        Route::get('/userSecurity', [Log::class, 'getUserSecurityLogList']);

        // 日志统计
        Route::get('/statistics', [Log::class, 'getLogStatistics']);

        // 日志清理
        Route::post('/clean', [Log::class, 'cleanExpiredLogs']);
    });


});
