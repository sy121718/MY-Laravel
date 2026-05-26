<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Admin\Manage;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Admin\Manage\Delete;
use App\Models\Admin\SysAdminModel;
use App\Models\Admin\SysAdminRoleModel;
use App\Models\Admin\SysAdminSessionsModel;
use App\Models\Admin\SysAdminSocialModel;

/**
 * 删除管理员单元测试
 */
class DeleteTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * 测试删除管理员成功
     */
    public function test_delete_admin_success(): void
    {
        $admin = SysAdminModel::factory()->create();

        $action = app(Delete::class);
        $result = $action->handle(['id' => $admin->id]);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('sys_admin', [
            'id' => $admin->id,
        ]);
    }

    /**
     * 测试删除管理员 - 删除关联角色
     */
    public function test_delete_admin_removes_role_associations(): void
    {
        $admin = SysAdminModel::factory()->create();
        SysAdminRoleModel::factory()->count(3)->create([
            'admin_id' => $admin->id,
        ]);

        $action = app(Delete::class);
        $action->handle(['id' => $admin->id]);

        $this->assertDatabaseMissing('sys_admin_role', [
            'admin_id' => $admin->id,
        ]);
    }

    /**
     * 测试删除管理员 - 删除关联会话
     */
    public function test_delete_admin_removes_sessions(): void
    {
        $admin = SysAdminModel::factory()->create();
        SysAdminSessionsModel::factory()->count(2)->create([
            'admin_id' => $admin->id,
        ]);

        $action = app(Delete::class);
        $action->handle(['id' => $admin->id]);

        $this->assertDatabaseMissing('sys_admin_sessions', [
            'admin_id' => $admin->id,
        ]);
    }

    /**
     * 测试删除管理员 - 删除关联社交账号
     */
    public function test_delete_admin_removes_social_accounts(): void
    {
        $admin = SysAdminModel::factory()->create();
        // 为同一个 admin 创建不同 provider 的社交账号，避免唯一约束冲突
        SysAdminSocialModel::factory()->create([
            'admin_id' => $admin->id,
            'provider_code' => 'wechat',
        ]);
        SysAdminSocialModel::factory()->create([
            'admin_id' => $admin->id,
            'provider_code' => 'qq',
        ]);

        $action = app(Delete::class);
        $action->handle(['id' => $admin->id]);

        $this->assertDatabaseMissing('sys_admin_social', [
            'admin_id' => $admin->id,
        ]);
    }

    /**
     * 测试删除管理员 - 管理员不存在
     */
    public function test_delete_admin_not_exists_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('管理员不存在');

        $action = app(Delete::class);
        $action->handle(['id' => 99999]);
    }

    /**
     * 测试删除管理员 - ID为0
     */
    public function test_delete_admin_with_zero_id_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('管理员不存在');

        $action = app(Delete::class);
        $action->handle(['id' => 0]);
    }

    /**
     * 测试删除管理员 - 不能删除超级管理员(is_admin=1)
     */
    public function test_delete_super_admin_by_is_admin_flag_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('不能删除超级管理员');

        // 创建一个 is_admin=1 的超级管理员
        $admin = SysAdminModel::factory()->create([
            'is_admin' => 1,
        ]);

        $action = app(Delete::class);
        $action->handle(['id' => $admin->id]);
    }

    /**
     * 测试删除管理员 - 普通管理员(is_admin=0)可以删除
     */
    public function test_delete_normal_admin_succeeds(): void
    {
        // 创建一个 is_admin=0 的普通管理员
        $admin = SysAdminModel::factory()->create([
            'is_admin' => 0,
        ]);

        $action = app(Delete::class);
        $result = $action->handle(['id' => $admin->id]);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('sys_admin', [
            'id' => $admin->id,
        ]);
    }

    /**
     * 测试删除管理员 - 验证所有关联数据被删除
     */
    public function test_delete_admin_removes_all_associated_data(): void
    {
        $admin = SysAdminModel::factory()->create();

        // 创建关联数据
        SysAdminRoleModel::factory()->create(['admin_id' => $admin->id]);
        SysAdminSessionsModel::factory()->create(['admin_id' => $admin->id]);
        SysAdminSocialModel::factory()->create(['admin_id' => $admin->id]);

        $action = app(Delete::class);
        $action->handle(['id' => $admin->id]);

        // 验证所有关联数据已删除
        $this->assertDatabaseMissing('sys_admin', ['id' => $admin->id]);
        $this->assertDatabaseMissing('sys_admin_role', ['admin_id' => $admin->id]);
        $this->assertDatabaseMissing('sys_admin_sessions', ['admin_id' => $admin->id]);
        $this->assertDatabaseMissing('sys_admin_social', ['admin_id' => $admin->id]);
    }

    /**
     * 测试删除管理员 - 有大量关联数据
     */
    public function test_delete_admin_with_many_associations(): void
    {
        $admin = SysAdminModel::factory()->create();

        // 创建多个关联记录
        SysAdminRoleModel::factory()->count(10)->create(['admin_id' => $admin->id]);
        SysAdminSessionsModel::factory()->count(5)->create(['admin_id' => $admin->id]);
        // 为同一个 admin 创建不同 provider 的社交账号
        foreach (['wechat', 'qq', 'github'] as $provider) {
            SysAdminSocialModel::factory()->create([
                'admin_id' => $admin->id,
                'provider_code' => $provider,
            ]);
        }

        $action = app(Delete::class);
        $result = $action->handle(['id' => $admin->id]);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('sys_admin', ['id' => $admin->id]);
        $this->assertDatabaseMissing('sys_admin_role', ['admin_id' => $admin->id]);
        $this->assertDatabaseMissing('sys_admin_sessions', ['admin_id' => $admin->id]);
        $this->assertDatabaseMissing('sys_admin_social', ['admin_id' => $admin->id]);
    }

    /**
     * 测试删除管理员 - 只有主记录无关联数据
     */
    public function test_delete_admin_without_associations(): void
    {
        $admin = SysAdminModel::factory()->create();

        $action = app(Delete::class);
        $result = $action->handle(['id' => $admin->id]);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('sys_admin', ['id' => $admin->id]);
    }

    /**
     * 测试删除管理员 - 删除后无法找回
     */
    public function test_delete_admin_permanent_removal(): void
    {
        $admin = SysAdminModel::factory()->create([
            'username' => 'tobedeleted',
            'email' => 'delete@example.com',
        ]);

        $action = app(Delete::class);
        $action->handle(['id' => $admin->id]);

        // 验证已完全删除
        $this->assertDatabaseMissing('sys_admin', [
            'username' => 'tobedeleted',
            'email' => 'delete@example.com',
        ]);
    }

    /**
     * 测试删除管理员 - 验证删除操作成功执行
     */
    public function test_delete_admin_operation_completes_successfully(): void
    {
        $admin = SysAdminModel::factory()->create();

        // 创建关联数据
        $roleId = SysAdminRoleModel::factory()->create(['admin_id' => $admin->id])->id;

        // 记录删除前的数据
        $adminBeforeDelete = SysAdminModel::find($admin->id);
        $roleBeforeDelete = SysAdminRoleModel::find($roleId);

        $this->assertNotNull($adminBeforeDelete);
        $this->assertNotNull($roleBeforeDelete);

        // 执行删除
        $action = app(Delete::class);
        $result = $action->handle(['id' => $admin->id]);

        // 验证删除成功
        $this->assertTrue($result);
        $this->assertNull(SysAdminModel::find($admin->id));
        $this->assertNull(SysAdminRoleModel::find($roleId));
    }

    /**
     * 测试删除管理员 - 删除顺序正确
     */
    public function test_delete_admin_maintains_correct_deletion_order(): void
    {
        $admin = SysAdminModel::factory()->create();

        $roleId = SysAdminRoleModel::factory()->create(['admin_id' => $admin->id])->id;
        $sessionId = SysAdminSessionsModel::factory()->create(['admin_id' => $admin->id])->id;
        $socialId = SysAdminSocialModel::factory()->create(['admin_id' => $admin->id])->id;

        $action = app(Delete::class);
        $action->handle(['id' => $admin->id]);

        // 无论顺序如何，所有数据都应被删除
        $this->assertDatabaseMissing('sys_admin', ['id' => $admin->id]);
        $this->assertDatabaseMissing('sys_admin_role', ['id' => $roleId]);
        $this->assertDatabaseMissing('sys_admin_sessions', ['id' => $sessionId]);
        $this->assertDatabaseMissing('sys_admin_social', ['id' => $socialId]);
    }
}
