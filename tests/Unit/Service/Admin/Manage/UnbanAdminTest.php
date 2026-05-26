<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Admin\Manage;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Admin\Manage\UnbanAdmin;
use App\Models\Admin\SysAdminModel;
use Illuminate\Support\Facades\DB;

/**
 * 解封管理员单元测试
 */
class UnbanAdminTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * 测试解封管理员成功
     */
    public function test_unban_admin_success(): void
    {
        $admin = SysAdminModel::factory()->create([
            'status' => 0,
        ]);

        $action = app(UnbanAdmin::class);
        $action->handle(['id' => $admin->id]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertEquals(1, $updatedAdmin->status);
    }

    /**
     * 测试解封管理员 - 管理员不存在
     */
    public function test_unban_admin_not_exists_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('管理员不存在');

        $action = app(UnbanAdmin::class);
        $action->handle(['id' => 99999]);
    }

    /**
     * 测试解封管理员 - ID为0
     */
    public function test_unban_admin_with_zero_id_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('管理员ID不能为空');

        $action = app(UnbanAdmin::class);
        $action->handle(['id' => 0]);
    }

    /**
     * 测试解封管理员 - ID为负数
     */
    public function test_unban_admin_with_negative_id_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('管理员ID不能为空');

        $action = app(UnbanAdmin::class);
        $action->handle(['id' => -1]);
    }

    /**
     * 测试解封管理员 - 重置登录失败次数
     */
    public function test_unban_admin_resets_login_failure_count(): void
    {
        $admin = SysAdminModel::factory()->create([
            'status' => 0,
            'login_failure_count' => 5,
        ]);

        $action = app(UnbanAdmin::class);
        $action->handle(['id' => $admin->id]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertEquals(0, $updatedAdmin->login_failure_count);
    }

    /**
     * 测试解封管理员 - 在事务中执行
     */
    public function test_unban_admin_in_transaction(): void
    {
        $admin = SysAdminModel::factory()->create([
            'status' => 0,
        ]);

        DB::transaction(function() use ($admin) {
            $action = app(UnbanAdmin::class);
            $action->handle(['id' => $admin->id]);
        });

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertEquals(1, $updatedAdmin->status);
    }

    /**
     * 测试解封管理员 - 已启用的管理员
     */
    public function test_unban_already_active_admin(): void
    {
        $admin = SysAdminModel::factory()->create([
            'status' => 1,
            'login_failure_count' => 0,
        ]);

        $action = app(UnbanAdmin::class);
        $action->handle(['id' => $admin->id]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertEquals(1, $updatedAdmin->status);
        $this->assertEquals(0, $updatedAdmin->login_failure_count);
    }

    /**
     * 测试解封管理员 - 不影响其他字段
     */
    public function test_unban_admin_does_not_affect_other_fields(): void
    {
        $admin = SysAdminModel::factory()->create([
            'status' => 0,
            'username' => 'bannedadmin',
            'email' => 'banned@example.com',
            'name' => '被封管理员',
            'phone' => '13800138000',
        ]);

        $action = app(UnbanAdmin::class);
        $action->handle(['id' => $admin->id]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertEquals('bannedadmin', $updatedAdmin->username);
        $this->assertEquals('banned@example.com', $updatedAdmin->email);
        $this->assertEquals('被封管理员', $updatedAdmin->name);
        $this->assertEquals('13800138000', $updatedAdmin->phone);
    }

    /**
     * 测试解封管理员 - 有登录失败次数的解封
     */
    public function test_unban_admin_with_high_failure_count(): void
    {
        $admin = SysAdminModel::factory()->create([
            'status' => 0,
            'login_failure_count' => 99,
        ]);

        $action = app(UnbanAdmin::class);
        $action->handle(['id' => $admin->id]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertEquals(0, $updatedAdmin->login_failure_count);
        $this->assertEquals(1, $updatedAdmin->status);
    }

    /**
     * 测试解封管理员 - 验证所有更新字段
     */
    public function test_unban_admin_updates_all_required_fields(): void
    {
        $admin = SysAdminModel::factory()->create([
            'status' => 0,
            'login_failure_count' => 3,
        ]);

        $action = app(UnbanAdmin::class);
        $action->handle(['id' => $admin->id]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertEquals(1, $updatedAdmin->status);
        $this->assertEquals(0, $updatedAdmin->login_failure_count);
    }

    /**
     * 测试解封管理员 - 连续封禁解封
     */
    public function test_unban_admin_after_multiple_bans(): void
    {
        $admin = SysAdminModel::factory()->create([
            'status' => 0,
            'login_failure_count' => 10,
        ]);

        $action = app(UnbanAdmin::class);
        $action->handle(['id' => $admin->id]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertEquals(1, $updatedAdmin->status);
    }
}
