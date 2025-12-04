<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AdminController;

Route::get('/', function () {
    return view('welcome');
});


// 简单测试路由，完全不使用web中间件
Route::get('/test', function () {
    return response()->json([
        'message' => '简单测试成功！',
        'status' => 'success',
        'timestamp' => now(),
        'php_version' => PHP_VERSION,
        'laravel_version' => app()->version()
    ]);
})->withoutMiddleware(['web']);

// 管理员路由组
Route::prefix('admin')->group(function () {
    // 测试路由
    Route::get('/test', [AdminController::class, 'test'])->name('admin.test');
    
    // 管理员首页
    Route::get('/', [AdminController::class, 'index'])->name('admin.index');
    
    // 用户管理
    Route::get('/users', [AdminController::class, 'users'])->name('admin.users');
})->withoutMiddleware(['web']);
