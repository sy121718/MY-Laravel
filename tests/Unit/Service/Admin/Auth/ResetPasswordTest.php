<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Admin\Auth;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Admin\Auth\ResetPassword;
use App\Models\Admin\SysAdminModel;
use Illuminate\Support\Facades\Hash;

/**
 * 管理员密码重置单元测试
 */
class ResetPasswordTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * 测试重置密码成功
     */
    public function test_reset_password_success(): void
    {
        $admin = SysAdminModel::factory()->create([
            'password' => Hash::make('old_password'),
        ]);

        $action = app(ResetPassword::class);
        $action->handle([
            'admin_id' => $admin->id,
            'new_password' => 'new_password_123',
        ]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertTrue(Hash::check('new_password_123', $updatedAdmin->password));
        $this->assertFalse(Hash::check('old_password', $updatedAdmin->password));
    }

    /**
     * 测试重置密码 - 管理员ID为空
     */
    public function test_reset_password_empty_admin_id_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('管理员ID不能为空');

        $action = app(ResetPassword::class);
        $action->handle([
            'admin_id' => 0,
            'new_password' => 'new_password_123',
        ]);
    }

    /**
     * 测试重置密码 - 管理员ID为负数
     */
    public function test_reset_password_negative_admin_id_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('管理员ID不能为空');

        $action = app(ResetPassword::class);
        $action->handle([
            'admin_id' => -1,
            'new_password' => 'new_password_123',
        ]);
    }

    /**
     * 测试重置密码 - 新密码为空
     */
    public function test_reset_password_empty_password_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('新密码不能为空');

        $admin = SysAdminModel::factory()->create();

        $action = app(ResetPassword::class);
        $action->handle([
            'admin_id' => $admin->id,
            'new_password' => '',
        ]);
    }

    /**
     * 测试重置密码 - 新密码未提供
     */
    public function test_reset_password_missing_password_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('新密码不能为空');

        $admin = SysAdminModel::factory()->create();

        $action = app(ResetPassword::class);
        $action->handle([
            'admin_id' => $admin->id,
        ]);
    }

    /**
     * 测试重置密码 - 管理员不存在
     */
    public function test_reset_password_admin_not_exists_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('管理员不存在');

        $action = app(ResetPassword::class);
        $action->handle([
            'admin_id' => 99999,
            'new_password' => 'new_password_123',
        ]);
    }

    /**
     * 测试重置密码 - 密码加密
     */
    public function test_reset_password_hashes_correctly(): void
    {
        $admin = SysAdminModel::factory()->create();
        $plainPassword = 'MySecurePassword123!';

        $action = app(ResetPassword::class);
        $action->handle([
            'admin_id' => $admin->id,
            'new_password' => $plainPassword,
        ]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertNotEquals($plainPassword, $updatedAdmin->password);
        $this->assertTrue(Hash::check($plainPassword, $updatedAdmin->password));
    }

    /**
     * 测试重置密码 - 特殊字符密码
     */
    public function test_reset_password_with_special_characters(): void
    {
        $admin = SysAdminModel::factory()->create();
        $specialPassword = 'P@$$w0rd!#*&%^';

        $action = app(ResetPassword::class);
        $action->handle([
            'admin_id' => $admin->id,
            'new_password' => $specialPassword,
        ]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertTrue(Hash::check($specialPassword, $updatedAdmin->password));
    }

    /**
     * 测试重置密码 - 长密码
     */
    public function test_reset_password_with_long_password(): void
    {
        $admin = SysAdminModel::factory()->create();
        $longPassword = str_repeat('a', 100) . '1!A';

        $action = app(ResetPassword::class);
        $action->handle([
            'admin_id' => $admin->id,
            'new_password' => $longPassword,
        ]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertTrue(Hash::check($longPassword, $updatedAdmin->password));
    }

    /**
     * 测试重置密码 - 不影响其他字段
     */
    public function test_reset_password_does_not_affect_other_fields(): void
    {
        $admin = SysAdminModel::factory()->create([
            'username' => 'testadmin',
            'email' => 'test@example.com',
            'status' => 1,
        ]);

        $action = app(ResetPassword::class);
        $action->handle([
            'admin_id' => $admin->id,
            'new_password' => 'new_password_123',
        ]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertEquals('testadmin', $updatedAdmin->username);
        $this->assertEquals('test@example.com', $updatedAdmin->email);
        $this->assertEquals(1, $updatedAdmin->status);
    }
}
