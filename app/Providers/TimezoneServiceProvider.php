<?php
declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

/**
 * 时区服务提供者
 *
 * 处理数据库时区转换，确保 DATETIME 字段正确转换时区
 */
class TimezoneServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // 只在第一次数据库连接时设置时区
        if ($this->app->runningInConsole()) {
            // CLI 环境直接设置
            $this->setDatabaseTimezone();
        } else {
            // HTTP 环境，在第一次请求时设置
            $this->app['events']->listen('bootstrapped:*', function () {
                static $set = false;
                if (!$set) {
                    $this->setDatabaseTimezone();
                    $set = true;
                }
            });
        }
    }

    /**
     * 设置数据库时区会话变量
     */
    protected function setDatabaseTimezone(): void
    {
        try {
            $connection = DB::connection();

            // 只处理 MySQL
            if ($connection->getDriverName() !== 'mysql') {
                return;
            }

            // 获取应用时区
            $appTimezone = config('app.timezone', 'UTC');

            // 计算与 UTC 的偏移量
            $date = new \DateTime('now', new \DateTimeZone($appTimezone));
            $offset = $date->format('P'); // 例如: +00:00, +01:00, -05:00

            // 设置 MySQL 会话时区
            $connection->statement("SET time_zone = '$offset'");
        } catch (\Exception $e) {
            // 静默失败
        }
    }
}
