<?php

use App\Http\Controllers\Woocommerce\Customer;
use App\Http\Controllers\Woocommerce\Order;
use App\Http\Controllers\Woocommerce\Product;
use App\Http\Controllers\Woocommerce\Site;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Woocommerce\Reports;

/*
|--------------------------------------------------------------------------
| WooCommerce 模块路由
|--------------------------------------------------------------------------
|
| WooCommerce相关功能的API路由
| 包括：站点配置管理、商品管理、订单管理、客户管理等
|
*/
// WooCommerce 站点配置管理路由组（需要认证 + 权限验证）
// Route::prefix('woocommerce')->middleware(['jwt', 'permission'])->group(function () {
    Route::prefix('woocommerce')->group(function () {
    // 站点配置路由
    Route::prefix('sites')->group(function () {
        // 获取用户自己的站点配置列表
        Route::get('list', [Site::class, 'myList']);
        Route::get('dropdown', [Site::class, 'selectSite']);
        // 获取所有站点配置列表（超管权限）
        Route::get('all', [Site::class, 'index']);
        // 获取站点配置详情
        Route::get('{id}', [Site::class, 'show']);
        // 创建站点配置
        Route::post('create', [Site::class, 'store']);
        // 更新站点配置
        Route::post('update', [Site::class, 'update']);
        // 删除单个站点配置
        Route::delete('delete', [Site::class, 'destroy']);
        // 批量删除站点配置
        Route::delete('batchDelete', [Site::class, 'batchDelete']);
        // 测试站点连接
        Route::post('{id}/test', [Site::class, 'testConnection']);
        // 获取所有站点
        // 网站权限管理
        Route::prefix('permissions')->group(function () {
            // 获取当前用户有权限的站点ID列表
            Route::get('getSiteIds', [Site::class, 'getSiteIds']);
            // 获取所有的站点列表
            Route::get('allSites', [Site::class, 'getAllSite']);
            // 分配网站权限给管理员
            Route::post('assign', [Site::class, 'assignPermissions']);
            // 删除管理员的网站权限
            Route::delete('remove', [Site::class, 'removePermissions']);
        });
    });





    Route::prefix('products')->group(function () {
        Route::match(['GET', 'POST'], 'sync', [Product::class, 'getProducts']);
        Route::get('list', [Product::class, 'list']);
        Route::get('find', [Product::class, 'findProducts']);
        Route::get('categoriesAll', [Product::class, 'categoriesAll']);

    });
    Route::prefix('customers')->group(function () {
        Route::match(['GET', 'POST'], 'sync', [Customer::class, 'getCustomers']);
        Route::get('list', [Customer::class, 'list']);
        Route::get('info/{id}', [Customer::class, 'CustomerInfo']);
        Route::get('find', [Customer::class, 'findCustomers']);
        Route::get('overview', [Customer::class, 'Overview']);
        Route::get('newCustomers', [Customer::class, 'NewCustomer']);
                      Route::get('worthCustomer', [Customer::class, 'CustomerValue']);
        Route::get('rfmCustomer', [Customer::class, 'RfmCustomer']);
        Route::get('cohortCustomer', [Customer::class, 'CohortCustomer']);
        Route::get('repurchaseCustomer', [Customer::class, 'RepurchaseCustomer']);
    });


    Route::prefix('orders')->group(function () {
        Route::match(['GET', 'POST'], 'sync', [Order::class, 'getOrders']);
        Route::get('list', [Order::class, 'list']);
        Route::get('find', [Order::class, 'findOrders']);

    });


    Route::prefix('basis')->group(function () {
        Route::get('all', [Order::class, 'statOptionsAll']);
        Route::get('country', [Site::class, 'country']);
    });


    Route::prefix('reports')->group(function () {
        Route::get('salesTraffic', [Reports::class, 'index']);
        Route::get('salesProduct', [Reports::class, 'salesProduct']);
        Route::get('unitsOrdered', [Reports::class, 'unitsOrdered']);
        Route::get('orderedProductSales', [Reports::class, 'orderedProductSales']);
        Route::get('salesProductSummary', [Reports::class, 'salesProductSummary']);
        // 区间回头客占比分析
        Route::get('returningRate', [Reports::class, 'returningRate']);
        // 回头客整体概览统计
        Route::get('returningCustomersOverall', [Reports::class, 'returningCustomersOverall']);
    });



});
