<?php

declare(strict_types=1);

/**
 * SQL 查询记录器
 * 在 phpunit.xml 中配置为 bootstrap 文件
 * 会将每个测试的 SQL 查询记录到临时文件
 */

use Illuminate\Support\Facades\DB;

$sqlLogFile = storage_path('logs/test-results/sql-queries.json');
@unlink($sqlLogFile);

$currentTest = '';
$sqlData = [];

DB::listen(function ($query) use (&$sqlData, &$currentTest, $sqlLogFile) {
    if (empty($currentTest)) {
        return;
    }

    if (!isset($sqlData[$currentTest])) {
        $sqlData[$currentTest] = [
            'count' => 0,
            'queries' => [],
        ];
    }

    $sqlData[$currentTest]['count']++;
    $sqlData[$currentTest]['queries'][] = [
        'sql' => $query->sql,
        'bindings' => $query->bindings,
        'time' => round($query->time, 2),
    ];

    // 实时写入文件
    file_put_contents($sqlLogFile, json_encode($sqlData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
});

// 注册测试名称监听器
if (class_exists(\PHPUnit\Framework\TestCase::class)) {
    // 在测试开始时设置当前测试名称
    $setTestName = function ($name) use (&$currentTest) {
        $currentTest = $name;
    };
}
