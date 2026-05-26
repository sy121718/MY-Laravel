<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Ops\Session;

use Tests\TestCase;
use App\Service\Ops\Session\CleanExpired;
use App\Models\Admin\SysAdminSessionsModel;

class CleanExpiredTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        SysAdminSessionsModel::query()->delete();
    }

    public function test_handle_deletes_expired_sessions(): void
    {
        // 创建过期会话
        SysAdminSessionsModel::factory()->count(3)->create([
            'expires_at' => now()->subDay(),
            'status' => 1,
        ]);

        // 创建活跃会话
        SysAdminSessionsModel::factory()->count(2)->create([
            'expires_at' => now()->addDay(),
            'status' => 1,
        ]);

        $action = app(CleanExpired::class);
        $result = $action->handle();

        $this->assertEquals(3, $result);
        $this->assertEquals(2, SysAdminSessionsModel::count());
    }

    public function test_handle_returns_zero_when_no_expired_sessions(): void
    {
        SysAdminSessionsModel::factory()->count(3)->create([
            'expires_at' => now()->addDay(),
            'status' => 1,
        ]);

        $action = app(CleanExpired::class);
        $result = $action->handle();

        $this->assertEquals(0, $result);
        $this->assertEquals(3, SysAdminSessionsModel::count());
    }

    public function test_handle_returns_zero_when_table_empty(): void
    {
        $action = app(CleanExpired::class);
        $result = $action->handle();

        $this->assertEquals(0, $result);
    }

    public function test_handle_deletes_sessions_with_expired_time(): void
    {
        // 创建刚好过期的会话
        SysAdminSessionsModel::factory()->create([
            'expires_at' => now()->subSecond(),
            'status' => 1,
        ]);

        // 创建未过期的会话
        SysAdminSessionsModel::factory()->create([
            'expires_at' => now()->addSecond(),
            'status' => 1,
        ]);

        $action = app(CleanExpired::class);
        $result = $action->handle();

        $this->assertEquals(1, $result);
        $this->assertEquals(1, SysAdminSessionsModel::count());
    }

    public function test_handle_deletes_inactive_expired_sessions(): void
    {
        SysAdminSessionsModel::factory()->count(2)->create([
            'expires_at' => now()->subDay(),
            'status' => 0,
        ]);

        SysAdminSessionsModel::factory()->create([
            'expires_at' => now()->addDay(),
            'status' => 0,
        ]);

        $action = app(CleanExpired::class);
        $result = $action->handle();

        // 应该删除2个过期的，不管状态如何
        $this->assertEquals(2, $result);
        $this->assertEquals(1, SysAdminSessionsModel::count());
    }
}
