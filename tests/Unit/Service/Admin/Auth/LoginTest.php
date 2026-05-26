<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Admin\Auth;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Admin\Auth\Login;
use App\Models\Admin\SysAdminModel;
use App\Models\Admin\SysAdminSessionsModel;
use App\Models\Admin\SysAdminRoleModel;
use App\Service\Ops\Session\CreateSession;
use App\Service\Ops\Session\BatchKickout;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Mockery;

/**
 * 管理员登录认证单元测试
 */
class LoginTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * 测试管理员登录成功
     */
    public function test_login_success(): void
    {
        $password = 'password123';
        $admin = SysAdminModel::factory()->create([
            'username' => 'testadmin',
            'password' => Hash::make($password),
            'status' => 1,
        ]);

        // 模拟 JWT Auth - 使用 Mockery::on() 匹配任何管理员对象
        $jwtMock = Mockery::mock('Tymon\JWTAuth\JWTGuard');
        $jwtMock->shouldReceive('login')
            ->with(Mockery::on(function ($arg) use ($admin) {
                return $arg instanceof SysAdminModel && $arg->username === 'testadmin';
            }))
            ->andReturn('test_token_123');
        $jwtMock->shouldReceive('factory->getTTL')->andReturn(60);

        // 模拟 Auth 工厂返回我们的模拟守卫
        $authFactory = Mockery::mock('Illuminate\Contracts\Auth\Factory');
        $authFactory->shouldReceive('guard')->with('admin')->andReturn($jwtMock);

        // 绑定到容器
        $this->app->instance('Illuminate\Contracts\Auth\Factory', $authFactory);

        // 模拟 CreateSession action - 使用类型约束和 any()
        $createSessionMock = Mockery::mock(CreateSession::class);
        $createSessionMock->shouldReceive('handle')
            ->once()
            ->with(Mockery::on(function ($arg) use ($admin) {
                return is_array($arg) &&
                    isset($arg['admin_id']) && $arg['admin_id'] === $admin->id &&
                    isset($arg['token']) && $arg['token'] === 'test_token_123' &&
                    isset($arg['user_agent']) && is_string($arg['user_agent']) &&
                    isset($arg['ip']) && is_string($arg['ip']);
            }))
            ->andReturn(true);

        $action = new Login(
            app(SysAdminModel::class),
            app(SysAdminSessionsModel::class),
            app(SysAdminRoleModel::class),
            $createSessionMock,
            app(BatchKickout::class)
        );

        $result = $action->handle([
            'username' => 'testadmin',
            'password' => $password,
        ]);

        $this->assertArrayHasKey('token', $result);
        $this->assertEquals('test_token_123', $result['token']);
        $this->assertEquals('bearer', $result['token_type']);
        $this->assertArrayHasKey('admin_info', $result);
        $this->assertArrayNotHasKey('password', $result['admin_info']);
    }

    /**
     * 测试管理员登录 - 用户名不存在
     */
    public function test_login_username_not_exists_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('账号或密码错误');

        $action = app(Login::class);
        $action->handle([
            'username' => 'nonexistent',
            'password' => 'password123',
        ]);
    }

    /**
     * 测试管理员登录 - 密码错误
     */
    public function test_login_wrong_password_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('账号或密码错误');

        SysAdminModel::factory()->create([
            'username' => 'testadmin',
            'password' => Hash::make('correct_password'),
            'status' => 1,
        ]);

        $action = app(Login::class);
        $action->handle([
            'username' => 'testadmin',
            'password' => 'wrong_password',
        ]);
    }

    /**
     * 测试管理员登录 - 账号已被禁用
     */
    public function test_login_disabled_account_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('账号已被禁用');

        SysAdminModel::factory()->create([
            'username' => 'testadmin',
            'password' => Hash::make('password123'),
            'status' => 0,
        ]);

        $action = app(Login::class);
        $action->handle([
            'username' => 'testadmin',
            'password' => 'password123',
        ]);
    }

    /**
     * 测试管理员登录 - Token生成失败
     */
    public function test_login_token_generation_fails_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Token生成失败');

        SysAdminModel::factory()->create([
            'username' => 'testadmin',
            'password' => Hash::make('password123'),
            'status' => 1,
        ]);

        // 模拟 JWT Auth to return false
        $jwtMock = Mockery::mock('Tymon\JWTAuth\JWTGuard');
        $jwtMock->shouldReceive('login')->andReturn(false);

        $authFactory = Mockery::mock('Illuminate\Contracts\Auth\Factory');
        $authFactory->shouldReceive('guard')->with('admin')->andReturn($jwtMock);

        $this->app->instance('Illuminate\Contracts\Auth\Factory', $authFactory);

        $action = app(Login::class);
        $action->handle([
            'username' => 'testadmin',
            'password' => 'password123',
        ]);
    }

    /**
     * 测试管理员登录 - 更新登录信息
     */
    public function test_login_updates_login_info(): void
    {
        $password = 'password123';
        $admin = SysAdminModel::factory()->create([
            'username' => 'testadmin',
            'password' => Hash::make($password),
            'status' => 1,
            'login_failure_count' => 3,
        ]);

        // 模拟 JWT Auth
        $jwtMock = Mockery::mock('Tymon\JWTAuth\JWTGuard');
        $jwtMock->shouldReceive('login')->andReturn('test_token_123');
        $jwtMock->shouldReceive('factory->getTTL')->andReturn(60);

        $authFactory = Mockery::mock('Illuminate\Contracts\Auth\Factory');
        $authFactory->shouldReceive('guard')->with('admin')->andReturn($jwtMock);

        $this->app->instance('Illuminate\Contracts\Auth\Factory', $authFactory);

        // 模拟 CreateSession action
        $createSessionMock = Mockery::mock(CreateSession::class);
        $createSessionMock->shouldReceive('handle')->once()->andReturn(true);

        $action = new Login(
            app(SysAdminModel::class),
            app(SysAdminSessionsModel::class),
            app(SysAdminRoleModel::class),
            $createSessionMock,
            app(BatchKickout::class)
        );

        $action->handle([
            'username' => 'testadmin',
            'password' => $password,
        ]);

        // 验证登录信息已更新 - 失败次数应重置为 0
        $this->assertDatabaseHas('sys_admin', [
            'id' => $admin->id,
            'login_failure_count' => 0,
        ]);
    }

    /**
     * 测试管理员登录 - 社交登录
     */
    public function test_login_with_social_login(): void
    {
        $password = 'password123';
        $admin = SysAdminModel::factory()->create([
            'username' => 'testadmin',
            'password' => Hash::make($password),
            'status' => 1,
        ]);

        // 模拟 JWT Auth
        $jwtMock = Mockery::mock('Tymon\JWTAuth\JWTGuard');
        $jwtMock->shouldReceive('login')->andReturn('test_token_123');
        $jwtMock->shouldReceive('factory->getTTL')->andReturn(60);

        $authFactory = Mockery::mock('Illuminate\Contracts\Auth\Factory');
        $authFactory->shouldReceive('guard')->with('admin')->andReturn($jwtMock);

        $this->app->instance('Illuminate\Contracts\Auth\Factory', $authFactory);

        // 模拟 CreateSession action
        $createSessionMock = Mockery::mock(CreateSession::class);
        $createSessionMock->shouldReceive('handle')->once()->andReturn(true);

        $action = new Login(
            app(SysAdminModel::class),
            app(SysAdminSessionsModel::class),
            app(SysAdminRoleModel::class),
            $createSessionMock,
            app(BatchKickout::class)
        );

        $result = $action->handle([
            'username' => 'testadmin',
            'password' => $password,
            'is_social_login' => true,
        ]);

        $this->assertArrayHasKey('token', $result);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
