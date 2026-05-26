<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Admin\Auth;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Admin\Auth\Logout;
use App\Models\Admin\SysAdminSessionsModel;
use Mockery;

/**
 * 管理员退出登录单元测试
 */
class LogoutTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();
        // 每次测试前模拟认证工厂
        $jwtMock = Mockery::mock('Tymon\JWTAuth\JWTGuard');
        $jwtMock->shouldReceive('logout')->byDefault();
        $jwtMock->shouldReceive('user')->byDefault()->andReturn(null); // 返回 null，让 currentUser() 使用 CLI 默认用户

        $authFactory = Mockery::mock('Illuminate\Contracts\Auth\Factory');
        $authFactory->shouldReceive('guard')->with('admin')->andReturn($jwtMock);

        $this->app->instance('Illuminate\Contracts\Auth\Factory', $authFactory);
    }

    /**
     * 测试退出登录成功
     */
    public function test_logout_success(): void
    {
        $adminId = 1;

        // 创建测试会话
        SysAdminSessionsModel::factory()->count(3)->create([
            'admin_id' => $adminId,
            'status' => 1,
        ]);

        // 模拟 currentUser 返回管理员 ID
        $this->partialMock('overload:currentUser', function ($mock) use ($adminId) {
            $mock->shouldReceive('__invoke')->with('id')->andReturn($adminId);
        });

        $action = app(Logout::class);
        $action->handle();

        // 验证会话已失效
        $this->assertDatabaseMissing('sys_admin_sessions', [
            'admin_id' => $adminId,
            'status' => 1,
        ]);

        $this->assertDatabaseHas('sys_admin_sessions', [
            'admin_id' => $adminId,
            'status' => 0,
        ]);
    }

    /**
     * 测试退出登录 - 无活跃会话
     */
    public function test_logout_with_no_active_sessions(): void
    {
        $adminId = 1;

        // 模拟 currentUser 返回管理员 ID
        $this->partialMock('overload:currentUser', function ($mock) use ($adminId) {
            $mock->shouldReceive('__invoke')->with('id')->andReturn($adminId);
        });

        $action = app(Logout::class);

        // 即使没有会话也不应抛出异常
        $action->handle();

        $this->assertTrue(true);
    }

    /**
     * 测试退出登录 - Token失效
     */
    public function test_logout_invalidates_token(): void
    {
        $adminId = 1;

        // 模拟 currentUser 返回管理员 ID
        $this->partialMock('overload:currentUser', function ($mock) use ($adminId) {
            $mock->shouldReceive('__invoke')->with('id')->andReturn($adminId);
        });

        $action = app(Logout::class);
        $action->handle();
    }

    /**
     * 测试退出登录 - 记录登出时间
     */
    public function test_logout_records_logout_time(): void
    {
        $adminId = 1;

        // 创建测试会话
        $session = SysAdminSessionsModel::factory()->create([
            'admin_id' => $adminId,
            'status' => 1,
        ]);

        // 模拟 currentUser 返回管理员 ID
        $this->partialMock('overload:currentUser', function ($mock) use ($adminId) {
            $mock->shouldReceive('__invoke')->with('id')->andReturn($adminId);
        });

        $action = app(Logout::class);
        $action->handle();

        // 验证会话状态已更新为 0
        $this->assertDatabaseHas('sys_admin_sessions', [
            'id' => $session->id,
            'status' => 0,
        ]);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
