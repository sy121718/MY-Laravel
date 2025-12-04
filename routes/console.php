<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Jobs\Woocommerce\SyncWoocommerceDataJob;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| WooCommerce 自动同步定时任务
|--------------------------------------------------------------------------
|
| 不在代码中设置执行时间，用宝塔面板的计划任务控制执行频率
| 每次调用 schedule:run 时都会执行
|
*/
Artisan::command('woocommerce:sync', function () {
    $startTime = now();
    $this->info('========================================');
    $this->info('开始执行 WooCommerce 数据同步...');
    $this->info('开始时间: ' . $startTime->format('Y-m-d H:i:s'));
    $this->info('========================================');
    
    try {
        \App\Jobs\Woocommerce\SyncWoocommerceDataJob::dispatchSync();
        $duration = now()->diffInSeconds($startTime);
        $this->info('========================================');
        $this->info('✓ 同步任务执行完成');
        $this->info('耗时: ' . $duration . ' 秒');
        $this->info('结束时间: ' . now()->format('Y-m-d H:i:s'));
        $this->info('详细日志请查看: storage/logs/laravel.log');
        $this->info('========================================');
    } catch (\Exception $e) {
        $this->error('========================================');
        $this->error('✗ 同步任务执行失败');
        $this->error('错误信息: ' . $e->getMessage());
        $this->error('========================================');
        throw $e;
    }
})->purpose('同步 WooCommerce 数据');
