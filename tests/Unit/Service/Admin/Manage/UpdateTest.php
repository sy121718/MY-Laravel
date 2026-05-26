<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Admin\Manage;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Admin\Manage\Update;
use App\Service\Admin\Manage\Dto\UpdateAdminDto;
use App\Models\Admin\SysAdminModel;
use App\Models\Role\SysRoleModel;
use App\Service\Role\AssignRoles;
use Illuminate\Support\Facades\Hash;
use Mockery;

/**
 * 更新管理员单元测试
 */
class UpdateTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * 测试更新管理员基本信息成功
     */
    public function test_update_admin_basic_info_success(): void
    {
        $admin = SysAdminModel::factory()->create([
            'username' => 'testadmin',
            'name' => '旧昵称',
            'email' => 'old@example.com',
        ]);

        $action = app(Update::class);
        $dto = new UpdateAdminDto(
            id: $admin->id,
            name: '新昵称',
            email: 'new@example.com'
        );

        $result = $action->handle($dto);

        $this->assertEquals('新昵称', $result['name']);
        $this->assertEquals('new@example.com', $result['email']);
        $this->assertDatabaseHas('sys_admin', [
            'id' => $admin->id,
            'name' => '新昵称',
            'email' => 'new@example.com',
        ]);
    }

    /**
     * 测试更新管理员 - 管理员不存在
     */
    public function test_update_admin_not_exists_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('管理员不存在');

        $action = app(Update::class);
        $dto = new UpdateAdminDto(
            id: 99999,
            name: '新昵称'
        );

        $action->handle($dto);
    }

    /**
     * 测试更新管理员 - ID为0
     */
    public function test_update_admin_with_zero_id_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('管理员不存在');

        $action = app(Update::class);
        $dto = new UpdateAdminDto(
            id: 0,
            name: '新昵称'
        );

        $action->handle($dto);
    }

    /**
     * 测试更新管理员 - 用户名重复
     */
    public function test_update_admin_duplicate_username_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('用户名已被占用');

        $admin1 = SysAdminModel::factory()->create(['username' => 'admin1']);
        $admin2 = SysAdminModel::factory()->create(['username' => 'admin2']);

        $action = app(Update::class);
        $dto = new UpdateAdminDto(
            id: $admin2->id,
            username: 'admin1'
        );

        $action->handle($dto);
    }

    /**
     * 测试更新管理员 - 相同用户名不报错
     */
    public function test_update_admin_same_username_no_error(): void
    {
        $admin = SysAdminModel::factory()->create(['username' => 'admin1']);

        $action = app(Update::class);
        $dto = new UpdateAdminDto(
            id: $admin->id,
            username: 'admin1',
            name: '新昵称'
        );

        $result = $action->handle($dto);

        $this->assertEquals('admin1', $result['username']);
    }

    /**
     * 测试更新管理员 - 邮箱重复
     */
    public function test_update_admin_duplicate_email_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('邮箱已被占用');

        $admin1 = SysAdminModel::factory()->create(['email' => 'admin1@example.com']);
        $admin2 = SysAdminModel::factory()->create(['email' => 'admin2@example.com']);

        $action = app(Update::class);
        $dto = new UpdateAdminDto(
            id: $admin2->id,
            email: 'admin1@example.com'
        );

        $action->handle($dto);
    }

    /**
     * 测试更新管理员 - 相同邮箱不报错
     */
    public function test_update_admin_same_email_no_error(): void
    {
        $admin = SysAdminModel::factory()->create(['email' => 'admin@example.com']);

        $action = app(Update::class);
        $dto = new UpdateAdminDto(
            id: $admin->id,
            email: 'admin@example.com',
            name: '新昵称'
        );

        $result = $action->handle($dto);

        $this->assertEquals('admin@example.com', $result['email']);
    }

    /**
     * 测试更新管理员 - 更新密码
     */
    public function test_update_admin_with_password(): void
    {
        $admin = SysAdminModel::factory()->create([
            'password' => Hash::make('old_password'),
        ]);

        $action = app(Update::class);
        $dto = new UpdateAdminDto(
            id: $admin->id,
            password: 'new_password'
        );

        $action->handle($dto);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertTrue(Hash::check('new_password', $updatedAdmin->password));
        $this->assertFalse(Hash::check('old_password', $updatedAdmin->password));
    }

    /**
     * 测试更新管理员 - 空密码不更新
     */
    public function test_update_admin_with_empty_password_skips_password(): void
    {
        $oldPassword = 'old_password';
        $admin = SysAdminModel::factory()->create([
            'password' => Hash::make($oldPassword),
        ]);

        $action = app(Update::class);
        $dto = new UpdateAdminDto(
            id: $admin->id,
            password: '',
            name: '新昵称'
        );

        $action->handle($dto);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertTrue(Hash::check($oldPassword, $updatedAdmin->password));
    }

    /**
     * 测试更新管理员 - 未提供密码不更新
     */
    public function test_update_admin_without_password_skips_password(): void
    {
        $oldPassword = 'old_password';
        $admin = SysAdminModel::factory()->create([
            'password' => Hash::make($oldPassword),
        ]);

        $action = app(Update::class);
        $dto = new UpdateAdminDto(
            id: $admin->id,
            name: '新昵称'
        );

        $action->handle($dto);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertTrue(Hash::check($oldPassword, $updatedAdmin->password));
    }

    /**
     * 测试更新管理员 - 更新角色
     */
    public function test_update_admin_with_roles(): void
    {
        $admin = SysAdminModel::factory()->create();
        $role1 = SysRoleModel::factory()->create();
        $role2 = SysRoleModel::factory()->create();

        // 模拟 AssignRoles action
        $assignRolesMock = Mockery::mock(AssignRoles::class);
        $assignRolesMock->shouldReceive('handle')
            ->once()
            ->with($admin->id, [$role1->id, $role2->id])
            ->andReturnNull();

        $action = new Update(
            app(SysAdminModel::class),
            $assignRolesMock
        );

        $dto = new UpdateAdminDto(
            id: $admin->id,
            name: '新昵称',
            roleIds: [$role1->id, $role2->id]
        );

        $result = $action->handle($dto);

        $this->assertEquals('新昵称', $result['name']);
    }

    /**
     * 测试更新管理员 - 空角色数组
     */
    public function test_update_admin_with_empty_role_ids(): void
    {
        $admin = SysAdminModel::factory()->create([
            'name' => '旧昵称',
        ]);

        $action = app(Update::class);
        $dto = new UpdateAdminDto(
            id: $admin->id,
            name: '新昵称',
            roleIds: []
        );

        $result = $action->handle($dto);

        $this->assertEquals('新昵称', $result['name']);
    }

    /**
     * 测试更新管理员 - 所有字段
     */
    public function test_update_admin_with_all_fields(): void
    {
        $admin = SysAdminModel::factory()->create();

        $action = app(Update::class);
        $dto = new UpdateAdminDto(
            id: $admin->id,
            username: 'newusername',
            password: 'newpassword',
            name: '新昵称',
            email: 'new@example.com',
            mobile: '13900139000',
            avatar: 'https://example.com/newavatar.jpg',
            roleIds: []
        );

        $result = $action->handle($dto);

        $this->assertEquals('newusername', $result['username']);
        $this->assertEquals('新昵称', $result['name']);
        $this->assertEquals('new@example.com', $result['email']);
        $this->assertEquals('13900139000', $result['mobile']); // 使用前端字段 mobile
    }

    /**
     * 测试更新管理员 - 事务回滚
     */
    public function test_update_admin_rolls_back_on_error(): void
    {
        $this->expectException(\Exception::class);

        $admin = SysAdminModel::factory()->create([
            'name' => '原始昵称',
        ]);

        // 模拟 AssignRoles 抛出异常
        $assignRolesMock = Mockery::mock(AssignRoles::class);
        $assignRolesMock->shouldReceive('handle')
            ->andThrow(new \Exception('Database error'));

        $action = new Update(
            app(SysAdminModel::class),
            $assignRolesMock
        );

        $dto = new UpdateAdminDto(
            id: $admin->id,
            name: '新昵称',
            roleIds: [1, 2]
        );

        try {
            $action->handle($dto);
        } catch (\Exception $e) {
            // 验证名称未更新
            $this->assertDatabaseHas('sys_admin', [
                'id' => $admin->id,
                'name' => '原始昵称',
            ]);
            throw $e;
        }
    }

    /**
     * 测试更新管理员 - 更新状态
     */
    public function test_update_admin_status(): void
    {
        $admin = SysAdminModel::factory()->create(['status' => 1]);

        $action = app(Update::class);
        $dto = new UpdateAdminDto(
            id: $admin->id,
            status: 0
        );

        $result = $action->handle($dto);

        $this->assertEquals(0, $result['status']);
        $this->assertDatabaseHas('sys_admin', [
            'id' => $admin->id,
            'status' => 0,
        ]);
    }

    /**
     * 测试更新管理员 - 部分字段更新
     */
    public function test_update_admin_partial_fields(): void
    {
        $admin = SysAdminModel::factory()->create([
            'name' => '旧昵称',
            'email' => 'old@example.com',
            'phone' => '13800138000', // Note: Database column is 'phone'
        ]);

        $action = app(Update::class);
        $dto = new UpdateAdminDto(
            id: $admin->id,
            name: '新昵称'
        );

        $result = $action->handle($dto);

        $this->assertEquals('新昵称', $result['name']);
        $this->assertEquals('old@example.com', $result['email']);
        $this->assertEquals('13800138000', $result['mobile']); // 使用前端字段 mobile
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
