<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Admin\Manage;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Admin\Manage\Create;
use App\Service\Admin\Manage\Dto\CreateAdminDto;
use App\Models\Admin\SysAdminModel;
use App\Models\Admin\SysAdminRoleModel;
use App\Models\Role\SysRoleModel;
use App\Service\Role\AssignRoles;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Mockery;

/**
 * 创建管理员单元测试
 */
class CreateTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * 测试创建管理员成功
     */
    public function test_create_admin_success(): void
    {
        $action = app(Create::class);
        $dto = new CreateAdminDto(
            username: 'newadmin',
            password: 'password123',
            name: '新管理员',
            email: 'newadmin@example.com',
            mobile: '13800138000'
        );

        $result = $action->handle($dto);

        $this->assertArrayHasKey('id', $result);
        $this->assertDatabaseHas('sys_admin', [
            'username' => 'newadmin',
            'name' => '新管理员',
            'email' => 'newadmin@example.com',
        ]);
    }

    /**
     * 测试创建管理员 - 密码加密
     */
    public function test_create_admin_hashes_password(): void
    {
        $action = app(Create::class);
        $plainPassword = 'password123';

        $dto = new CreateAdminDto(
            username: 'newadmin',
            password: $plainPassword
        );

        $action->handle($dto);

        $admin = SysAdminModel::where('username', 'newadmin')->first();
        $this->assertNotEquals($plainPassword, $admin->password);
        $this->assertTrue(Hash::check($plainPassword, $admin->password));
    }

    /**
     * 测试创建管理员 - 用户名为空
     */
    public function test_create_admin_empty_username_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('用户名不能为空');

        $action = app(Create::class);
        $dto = new CreateAdminDto(
            username: '',
            password: 'password123'
        );

        $action->handle($dto);
    }

    /**
     * 测试创建管理员 - 密码为空
     */
    public function test_create_admin_empty_password_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('密码不能为空');

        $action = app(Create::class);
        $dto = new CreateAdminDto(
            username: 'newadmin',
            password: ''
        );

        $action->handle($dto);
    }

    /**
     * 测试创建管理员 - 用户名重复
     */
    public function test_create_admin_duplicate_username_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('用户名已存在');

        SysAdminModel::factory()->create([
            'username' => 'existing_admin',
        ]);

        $action = app(Create::class);
        $dto = new CreateAdminDto(
            username: 'existing_admin',
            password: 'password123'
        );

        $action->handle($dto);
    }

    /**
     * 测试创建管理员 - 默认状态
     */
    public function test_create_admin_sets_default_status(): void
    {
        $action = app(Create::class);
        $dto = new CreateAdminDto(
            username: 'newadmin',
            password: 'password123'
        );

        $result = $action->handle($dto);

        $admin = SysAdminModel::find($result['id']);
        $this->assertEquals(1, $admin->status);
    }

    /**
     * 测试创建管理员 - 自定义状态
     */
    public function test_create_admin_with_custom_status(): void
    {
        $action = app(Create::class);
        $dto = new CreateAdminDto(
            username: 'newadmin',
            password: 'password123',
            status: 0
        );

        $result = $action->handle($dto);

        $admin = SysAdminModel::find($result['id']);
        $this->assertEquals(0, $admin->status);
    }

    /**
     * 测试创建管理员并分配角色
     */
    public function test_create_admin_with_roles(): void
    {
        // 创建角色
        $role1 = SysRoleModel::factory()->create();
        $role2 = SysRoleModel::factory()->create();

        // 模拟 AssignRoles action
        $assignRolesMock = Mockery::mock(AssignRoles::class);
        $assignRolesMock->shouldReceive('handle')
            ->once()
            ->with(Mockery::type('integer'), [$role1->id, $role2->id])
            ->andReturnNull();

        $action = new Create(
            app(SysAdminModel::class),
            $assignRolesMock
        );

        $dto = new CreateAdminDto(
            username: 'newadmin',
            password: 'password123',
            roleIds: [$role1->id, $role2->id]
        );

        $result = $action->handle($dto);

        $this->assertArrayHasKey('id', $result);
    }

    /**
     * 测试创建管理员 - 空角色数组
     */
    public function test_create_admin_with_empty_role_ids(): void
    {
        $action = app(Create::class);
        $dto = new CreateAdminDto(
            username: 'newadmin',
            password: 'password123',
            roleIds: []
        );

        $result = $action->handle($dto);

        $this->assertArrayHasKey('id', $result);
        $this->assertDatabaseHas('sys_admin', [
            'username' => 'newadmin',
        ]);
    }

    /**
     * 测试创建管理员 - 事务回滚
     */
    public function test_create_admin_rolls_back_on_error(): void
    {
        $this->expectException(\Exception::class);

        // 模拟 AssignRoles 抛出异常
        $assignRolesMock = Mockery::mock(AssignRoles::class);
        $assignRolesMock->shouldReceive('handle')
            ->andThrow(new \Exception('Database error'));

        $action = new Create(
            app(SysAdminModel::class),
            $assignRolesMock
        );

        $dto = new CreateAdminDto(
            username: 'newadmin',
            password: 'password123',
            roleIds: [1, 2]
        );

        try {
            $action->handle($dto);
        } catch (\Exception $e) {
            // 验证管理员未创建
            $this->assertDatabaseMissing('sys_admin', [
                'username' => 'newadmin',
            ]);
            throw $e;
        }
    }

    /**
     * 测试创建管理员 - 所有字段
     */
    public function test_create_admin_with_all_fields(): void
    {
        $action = app(Create::class);
        $dto = new CreateAdminDto(
            username: 'fulladmin',
            password: 'password123',
            name: '完整管理员',
            email: 'fulladmin@example.com',
            mobile: '13800138000',
            avatar: 'https://example.com/avatar.jpg',
            status: 1,
            roleIds: []
        );

        $result = $action->handle($dto);

        $admin = SysAdminModel::find($result['id']);
        $this->assertEquals('fulladmin', $admin->username);
        $this->assertEquals('完整管理员', $admin->name);
        $this->assertEquals('fulladmin@example.com', $admin->email);
        $this->assertEquals('13800138000', $admin->phone); // Note: The DTO field is 'mobile' but the DB column is 'phone'
        $this->assertEquals('https://example.com/avatar.jpg', $admin->avatar);
    }

    /**
     * 测试创建管理员 - 特殊字符用户名
     */
    public function test_create_admin_with_special_chars_in_username(): void
    {
        $action = app(Create::class);
        $dto = new CreateAdminDto(
            username: 'admin_123-test',
            password: 'password123'
        );

        $result = $action->handle($dto);

        $this->assertArrayHasKey('id', $result);
        $this->assertDatabaseHas('sys_admin', [
            'username' => 'admin_123-test',
        ]);
    }

    /**
     * 测试创建管理员 - 中文用户名
     */
    public function test_create_admin_with_chinese_username(): void
    {
        $action = app(Create::class);
        $dto = new CreateAdminDto(
            username: '管理员',
            password: 'password123'
        );

        $result = $action->handle($dto);

        $this->assertArrayHasKey('id', $result);
        $this->assertDatabaseHas('sys_admin', [
            'username' => '管理员',
        ]);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
