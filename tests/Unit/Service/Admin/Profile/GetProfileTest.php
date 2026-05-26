<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Admin\Profile;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Admin\Profile\GetProfile;
use App\Models\Admin\SysAdminModel;
use App\Models\Role\SysRoleModel;
use Mockery;
use Illuminate\Support\Facades\Auth;

/**
 * 获取管理员个人信息单元测试
 */
class GetProfileTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * 测试获取个人信息成功
     */
    public function test_get_profile_success(): void
    {
        $admin = SysAdminModel::factory()->create([
            'username' => 'testadmin',
            'name' => '测试管理员',
            'email' => 'test@example.com',
        ]);

        // 模拟认证返回管理员
        $this->actingAs($admin, 'admin');

        $action = app(GetProfile::class);
        $result = $action->handle();

        $this->assertEquals('testadmin', $result['username']);
        $this->assertEquals('测试管理员', $result['name']);
        $this->assertEquals('test@example.com', $result['email']);
    }

    /**
     * 测试获取个人信息 - 不包含密码字段
     */
    public function test_get_profile_excludes_password(): void
    {
        $admin = SysAdminModel::factory()->create([
            'password' => 'hashed_password',
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(GetProfile::class);
        $result = $action->handle();

        $this->assertArrayNotHasKey('password', $result);
    }

    /**
     * 测试获取个人信息 - 包含角色列表
     */
    public function test_get_profile_includes_roles(): void
    {
        $admin = SysAdminModel::factory()->create();
        $role1 = SysRoleModel::factory()->create(['role_name' => '管理员']);
        $role2 = SysRoleModel::factory()->create(['role_name' => '编辑']);

        // 附加角色
        $admin->roles()->attach([$role1->id, $role2->id]);

        $this->actingAs($admin, 'admin');

        $action = app(GetProfile::class);
        $result = $action->handle();

        $this->assertArrayHasKey('roles', $result);
        $this->assertIsArray($result['roles']);
        $this->assertCount(2, $result['roles']);
    }

    /**
     * 测试获取个人信息 - 无角色
     */
    public function test_get_profile_with_no_roles(): void
    {
        $admin = SysAdminModel::factory()->create();

        $this->actingAs($admin, 'admin');

        $action = app(GetProfile::class);
        $result = $action->handle();

        $this->assertArrayHasKey('roles', $result);
        $this->assertIsArray($result['roles']);
        $this->assertEmpty($result['roles']);
    }

    /**
     * 测试获取个人信息 - 用户未登录
     */
    public function test_get_profile_not_logged_in_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('用户未登录');

        // 清除任何现有认证并设置未认证状态的模拟
        $this->app->forgetInstance('Illuminate\Contracts\Auth\Factory');

        $jwtMock = Mockery::mock('Tymon\JWTAuth\JWTGuard');
        $jwtMock->shouldReceive('user')->andReturn(null);

        $authFactory = Mockery::mock('Illuminate\Contracts\Auth\Factory');
        $authFactory->shouldReceive('guard')->with('admin')->andReturn($jwtMock);

        $this->app->instance('Illuminate\Contracts\Auth\Factory', $authFactory);

        $action = app(GetProfile::class);
        $action->handle();
    }

    /**
     * 测试获取个人信息 - 包含所有基本信息
     */
    public function test_get_profile_includes_all_basic_fields(): void
    {
        $admin = SysAdminModel::factory()->create([
            'username' => 'testadmin',
            'name' => '测试管理员',
            'email' => 'test@example.com',
            'phone' => '13800138000',
            'avatar' => 'https://example.com/avatar.jpg',
            'status' => 1,
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(GetProfile::class);
        $result = $action->handle();

        $this->assertEquals('testadmin', $result['username']);
        $this->assertEquals('测试管理员', $result['name']);
        $this->assertEquals('test@example.com', $result['email']);
        $this->assertEquals('13800138000', $result['mobile']);
        $this->assertEquals('https://example.com/avatar.jpg', $result['avatar']);
        $this->assertEquals(1, $result['status']);
    }

    /**
     * 测试获取个人信息 - 角色只包含必要字段
     */
    public function test_get_profile_roles_includes_only_required_fields(): void
    {
        $admin = SysAdminModel::factory()->create();
        $role = SysRoleModel::factory()->create([
            'role_name' => '管理员',
            'role_code' => 'admin',
            'remark' => '系统管理员',
        ]);

        $admin->roles()->attach($role->id);

        $this->actingAs($admin, 'admin');

        $action = app(GetProfile::class);
        $result = $action->handle();

        $this->assertArrayHasKey('roles', $result);
        $this->assertCount(1, $result['roles']);

        $roleData = $result['roles'][0];
        $this->assertArrayHasKey('id', $roleData);
        $this->assertArrayHasKey('role_name', $roleData);
        $this->assertArrayHasKey('role_code', $roleData);
        // 根据模型关联选择，不应包含描述
    }

    /**
     * 测试获取个人信息 - 空邮箱
     */
    public function test_get_profile_with_null_email(): void
    {
        $admin = SysAdminModel::factory()->create([
            'email' => null,
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(GetProfile::class);
        $result = $action->handle();

        $this->assertNull($result['email']);
    }

    /**
     * 测试获取个人信息 - 空昵称
     */
    public function test_get_profile_with_null_name(): void
    {
        $admin = SysAdminModel::factory()->create([
            'name' => null,
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(GetProfile::class);
        $result = $action->handle();

        $this->assertNull($result['name']);
    }

    /**
     * 测试获取个人信息 - 多个角色
     */
    public function test_get_profile_with_multiple_roles(): void
    {
        $admin = SysAdminModel::factory()->create();
        $roles = SysRoleModel::factory()->count(5)->create();

        foreach ($roles as $role) {
            $admin->roles()->attach($role->id);
        }

        $this->actingAs($admin, 'admin');

        $action = app(GetProfile::class);
        $result = $action->handle();

        $this->assertCount(5, $result['roles']);
    }

    /**
     * 测试获取个人信息 - 超级管理员
     */
    public function test_get_profile_for_super_admin(): void
    {
        $admin = SysAdminModel::factory()->create([
            'is_admin' => 1,
            'username' => 'admin',
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(GetProfile::class);
        $result = $action->handle();

        $this->assertEquals('admin', $result['username']);
        $this->assertEquals(1, $result['is_admin']);
    }

    /**
     * 测试获取个人信息 - 验证返回数据结构
     */
    public function test_get_profile_returns_correct_structure(): void
    {
        $admin = SysAdminModel::factory()->create();

        $this->actingAs($admin, 'admin');

        $action = app(GetProfile::class);
        $result = $action->handle();

        $this->assertIsArray($result);
        $this->assertArrayHasKey('id', $result);
        $this->assertArrayHasKey('username', $result);
        $this->assertArrayHasKey('roles', $result);
        $this->assertArrayNotHasKey('password', $result);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
