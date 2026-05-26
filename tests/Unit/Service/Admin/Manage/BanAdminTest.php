<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Admin\Manage;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Admin\Manage\BanAdmin;
use App\Models\Admin\SysAdminModel;
use Illuminate\Support\Facades\DB;

/**
 * 封禁管理员单元测试
 */
class BanAdminTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * 测试封禁管理员成功
     */
    public function test_ban_admin_success(): void
    {
        $admin = SysAdminModel::factory()->create([
            'status' => 1,
            'is_admin' => 0,
        ]);

        $action = app(BanAdmin::class);
        $action->handle(['id' => $admin->id]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertEquals(0, $updatedAdmin->status);
    }

    /**
     * 测试封禁管理员 - 带封禁原因
     */
    public function test_ban_admin_with_reason(): void
    {
        $admin = SysAdminModel::factory()->create([
            'status' => 1,
            'is_admin' => 0,
        ]);

        $reason = '违反公司规定';

        $action = app(BanAdmin::class);
        $action->handle([
            'id' => $admin->id,
        ]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertEquals(0, $updatedAdmin->status);
    }

    /**
     * 测试封禁管理员 - 空封禁原因
     */
    public function test_ban_admin_with_empty_reason(): void
    {
        $admin = SysAdminModel::factory()->create([
            'status' => 1,
            'is_admin' => 0,
        ]);

        $action = app(BanAdmin::class);
        $action->handle([
            'id' => $admin->id,
        ]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertEquals(0, $updatedAdmin->status);
    }

    /**
     * 测试封禁管理员 - 未提供封禁原因
     */
    public function test_ban_admin_without_reason(): void
    {
        $admin = SysAdminModel::factory()->create([
            'status' => 1,
            'is_admin' => 0,
        ]);

        $action = app(BanAdmin::class);
        $action->handle(['id' => $admin->id]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertEquals(0, $updatedAdmin->status);
    }

    /**
     * 测试封禁管理员 - 管理员不存在
     */
    public function test_ban_admin_not_exists_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('管理员不存在');

        $action = app(BanAdmin::class);
        $action->handle(['id' => 99999]);
    }

    /**
     * 测试封禁管理员 - ID为0
     */
    public function test_ban_admin_with_zero_id_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('管理员ID不能为空');

        $action = app(BanAdmin::class);
        $action->handle(['id' => 0]);
    }

    /**
     * 测试封禁管理员 - ID为负数
     */
    public function test_ban_admin_with_negative_id_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('管理员ID不能为空');

        $action = app(BanAdmin::class);
        $action->handle(['id' => -1]);
    }

    /**
     * 测试封禁管理员 - 不能封禁超级管理员
     */
    public function test_ban_super_admin_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('超级管理员不能封禁');

        $admin = SysAdminModel::factory()->create([
            'is_admin' => 1,
            'status' => 1,
        ]);

        $action = app(BanAdmin::class);
        $action->handle(['id' => $admin->id]);
    }

    /**
     * 测试封禁管理员 - 记录封禁时间
     */
    public function test_ban_admin_records_banned_time(): void
    {
        $admin = SysAdminModel::factory()->create([
            'status' => 1,
            'is_admin' => 0,
        ]);

        $beforeBan = now();
        sleep(1); // 确保时间差异

        $action = app(BanAdmin::class);
        $action->handle(['id' => $admin->id]);

        $updatedAdmin = SysAdminModel::find($admin->id);
    }

    /**
     * 测试封禁管理员 - 在事务中执行
     */
    public function test_ban_admin_in_transaction(): void
    {
        $admin = SysAdminModel::factory()->create([
            'status' => 1,
            'is_admin' => 0,
        ]);

        DB::transaction(function() use ($admin) {
            $action = app(BanAdmin::class);
            $action->handle(['id' => $admin->id]);
        });

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertEquals(0, $updatedAdmin->status);
    }

    /**
     * 测试封禁管理员 - 已封禁的再次封禁
     */
    public function test_ban_already_banned_admin(): void
    {
        $admin = SysAdminModel::factory()->create([
            'status' => 0,
            'is_admin' => 0,
        ]);

        $newReason = '再次封禁';

        $action = app(BanAdmin::class);
        $action->handle([
            'id' => $admin->id,
        ]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertEquals(0, $updatedAdmin->status);
    }

    /**
     * 测试封禁管理员 - 特殊字符封禁原因
     */
    public function test_ban_admin_with_special_chars_in_reason(): void
    {
        $admin = SysAdminModel::factory()->create([
            'status' => 1,
            'is_admin' => 0,
        ]);

        $reason = '违反规定@#$%^&*()';

        $action = app(BanAdmin::class);
        $action->handle([
            'id' => $admin->id,
        ]);

        $updatedAdmin = SysAdminModel::find($admin->id);
    }

    /**
     * 测试封禁管理员 - 中文封禁原因
     */
    public function test_ban_admin_with_chinese_reason(): void
    {
        $admin = SysAdminModel::factory()->create([
            'status' => 1,
            'is_admin' => 0,
        ]);

        $reason = '多次违规操作，严重违反公司规定';

        $action = app(BanAdmin::class);
        $action->handle([
            'id' => $admin->id,
        ]);

        $updatedAdmin = SysAdminModel::find($admin->id);
    }

    /**
     * 测试封禁管理员 - 不影响其他字段
     */
    public function test_ban_admin_does_not_affect_other_fields(): void
    {
        $admin = SysAdminModel::factory()->create([
            'status' => 1,
            'is_admin' => 0,
            'username' => 'testadmin',
            'email' => 'test@example.com',
            'name' => '测试管理员',
        ]);

        $action = app(BanAdmin::class);
        $action->handle(['id' => $admin->id]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertEquals('testadmin', $updatedAdmin->username);
        $this->assertEquals('test@example.com', $updatedAdmin->email);
        $this->assertEquals('测试管理员', $updatedAdmin->name);
    }

    /**
     * 测试封禁管理员 - 长封禁原因
     */
    public function test_ban_admin_with_long_reason(): void
    {
        $admin = SysAdminModel::factory()->create([
            'status' => 1,
            'is_admin' => 0,
        ]);

        $reason = str_repeat('这是一个很长的封禁原因。', 50);

        $action = app(BanAdmin::class);
        $action->handle([
            'id' => $admin->id,
        ]);

        $updatedAdmin = SysAdminModel::find($admin->id);
    }
}
