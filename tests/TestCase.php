<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

abstract class TestCase extends BaseTestCase
{
    private static array $sqlData = [];
    private static string $redisKey = 'test_sql_data';

    /**
     * 获取 Redis 连接（如果可用）
     */
    private static function getRedis(): mixed
    {
        try {
            if (class_exists(Redis::class)) {
                return Redis::connection()->client();
            }
        } catch (\Exception $e) {
            // Redis 不可用
        }
        return null;
    }

    /**
     * 在每个测试前清理数据库
     */
    protected function setUp(): void
    {
        parent::setUp();

        // 禁用外键检查
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        // 清空所有业务表（保留系统表）
        $tables = [
            'sys_admin', 'sys_admin_role', 'sys_admin_sessions', 'sys_admin_site', 'sys_admin_social',
            'sys_login_log',
            'sys_role', 'sys_role_menu', 'sys_menus', 'sys_menu_permission',
            'sys_config', 'sys_permission_dict', 'sys_operation_logs',
            'notice', 'notice_read', 'notice_target',
            'sys_cron_job', 'sys_attachment', 'ip_blacklist',
            'sys_dict', 'sys_dict_item',
        ];

        foreach ($tables as $table) {
            try {
                DB::statement("TRUNCATE TABLE `{$table}`");
            } catch (\Exception $e) {
                // 表不存在，跳过
            }
        }

        // 重新启用外键检查
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        // 启用 SQL 查询日志
        DB::enableQueryLog();
    }

    /**
     * 在每个测试后收集 SQL 数据（按顺序存储）
     */
    protected function tearDown(): void
    {
        // 收集当前测试的 SQL 查询
        $queries = DB::getQueryLog();
        $queryCount = count($queries);

        // 按顺序存储（数组索引对应测试顺序）
        self::$sqlData[] = [
            'count' => $queryCount,
            'queries' => array_map(function ($query) {
                return [
                    'sql' => $query['query'],
                    'bindings' => $query['bindings'],
                    'time' => round($query['time'] ?? 0, 2),
                ];
            }, $queries),
        ];

        // 存储 SQL 数据（Redis 或文件）
        self::storeSqlData();

        // 清空查询日志
        DB::flushQueryLog();

        parent::tearDown();
    }

    /**
     * 存储 SQL 数据（Redis 或文件降级）
     */
    private static function storeSqlData(): void
    {
        $jsonData = json_encode(self::$sqlData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // 尝试使用 Redis
        $redis = self::getRedis();
        if ($redis) {
            try {
                $redis->setex(self::$redisKey, 600, $jsonData); // 10分钟过期
                return;
            } catch (\Exception $e) {
                // Redis 写入失败，降级到文件
            }
        }

        // 降级到文件
        $file = storage_path('logs/test-results/test-results.sql');
        $dir = dirname($file);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($file, $jsonData);
    }

    /**
     * 导出 SQL 数据为 JSON（供测试脚本调用）
     * 读取后自动删除 Redis 数据
     */
    public static function exportSqlData(): string
    {
        $data = null;

        // 尝试从 Redis 获取
        $redis = self::getRedis();
        if ($redis) {
            try {
                $data = $redis->get(self::$redisKey);
                // 读取后立即删除 Redis 数据
                if ($data !== null) {
                    $redis->del(self::$redisKey);
                    return $data;
                }
            } catch (\Exception $e) {
                // Redis 读取失败，降级到静态变量
            }
        }

        // 降级到静态变量
        return json_encode(self::$sqlData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
