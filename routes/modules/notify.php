<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Notify\Email;
use App\Http\Controllers\Notify\Notice;

// 通知模块路由组（需要认证 + 权限验证）
Route::prefix('notify')->middleware(['jwt.auth', 'permission'])->group(function () {

    // 邮件管理路由组
    Route::prefix('email')->group(function () {
        Route::get('/', [Email::class, 'index']);
        Route::get('/{id}', [Email::class, 'show']);
        Route::post('/send', [Email::class, 'send']);
        Route::post('/template/create', [Email::class, 'createTemplate']);
        Route::post('/template/update', [Email::class, 'updateTemplate']);
        Route::post('/template/delete', [Email::class, 'deleteTemplate']);
        Route::get('/template/list', [Email::class, 'getTemplateList']);
        Route::get('/config', [Email::class, 'getConfig']);
        Route::post('/config/update', [Email::class, 'updateConfig']);
        Route::post('/test', [Email::class, 'testConnection']);
    });

    // 通知管理路由组
    Route::prefix('notice')->group(function () {
        Route::get('/', [Notice::class, 'index']);
        Route::get('/{id}', [Notice::class, 'show']);
        Route::post('/create', [Notice::class, 'create']);
        Route::post('/update', [Notice::class, 'update']);
        Route::post('/delete', [Notice::class, 'delete']);
        Route::post('/batchDelete', [Notice::class, 'batchDelete']);
        Route::get('/my', [Notice::class, 'getMyNotices']);
        Route::post('/read', [Notice::class, 'markAsRead']);
        Route::post('/readAll', [Notice::class, 'markAllAsRead']);
        Route::get('/unreadCount', [Notice::class, 'getUnreadCount']);
        Route::post('/publish', [Notice::class, 'publish']);
        Route::post('/unpublish', [Notice::class, 'unpublish']);
    });

});
