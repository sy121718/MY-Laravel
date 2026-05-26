<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

/**
 * 测试控制器
 */
class TestController extends Controller
{
    /**
     * 测试方法
     */
    public function test()
    {
        return response()->json([
            'message' => '测试成功',
            'php_version' => PHP_VERSION,
            'time' => now()->toDateTimeString(),
            'env' => config('app.env'),
            'database' => config('database.connections.mysql.database')
        ]);
    }
}
