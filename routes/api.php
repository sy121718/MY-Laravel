<?php

use App\Http\Controllers\TestController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Woocommerce\Product;
use App\Http\Controllers\Woocommerce\Customer;
use App\Http\Controllers\Woocommerce\Order;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| 这里是API路由的主入口文件
| 所有的模块路由都从 routes/modules/ 文件夹中加载
|
*/

// 用户认证路由（使用Sanctum）
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// 系统测试路由

// WooCommerce API 测试路由组


Route::get('/aa',[TestController::class,'test']);

/*
|--------------------------------------------------------------------------
| 模块路由加载
|--------------------------------------------------------------------------
|
| 自动加载所有模块路由文件
|
*/

// 系统管理模块
require __DIR__.'/modules/system.php';

// 通知模块
require __DIR__.'/modules/notify.php';

// 运维模块
require __DIR__.'/modules/ops.php';



// WooCommerce模块（已删除）
// require __DIR__.'/modules/woocommerce.php';
