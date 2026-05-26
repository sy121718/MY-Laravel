<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Admin\Profile;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Admin\Profile\ChangePassword;
use App\Models\Admin\SysAdminModel;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Mockery;

/**
 * 修改管理员个人密码单元测试
 */
class ChangePasswordTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * 测试修改密码成功
     */
    public function test_change_password_success(): void
    {
        $oldPassword = 'old_password';
        $newPassword = 'new_password';

        $admin = SysAdminModel::factory()->create([
            'password' => Hash::make($oldPassword),
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(ChangePassword::class);
        $result = $action->handle($oldPassword, $newPassword);

        $this->assertTrue($result);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertTrue(Hash::check($newPassword, $updatedAdmin->password));
        $this->assertFalse(Hash::check($oldPassword, $updatedAdmin->password));
    }

    /**
     * 测试修改密码 - 用户未登录
     */
    public function test_change_password_not_logged_in_throws_exception(): void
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

        $action = app(ChangePassword::class);
        $action->handle('old_password', 'new_password');
    }

    /**
     * 测试修改密码 - 旧密码错误
     */
    public function test_change_password_wrong_old_password_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('旧密码错误');

        $admin = SysAdminModel::factory()->create([
            'password' => Hash::make('correct_old_password'),
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(ChangePassword::class);
        $action->handle('wrong_old_password', 'new_password');
    }

    /**
     * 测试修改密码 - 密码加密
     */
    public function test_change_password_hashes_new_password(): void
    {
        $oldPassword = 'old_password';
        $newPassword = 'new_password_123';

        $admin = SysAdminModel::factory()->create([
            'password' => Hash::make($oldPassword),
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(ChangePassword::class);
        $action->handle($oldPassword, $newPassword);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertNotEquals($newPassword, $updatedAdmin->password);
        $this->assertTrue(Hash::check($newPassword, $updatedAdmin->password));
    }

    /**
     * 测试修改密码 - 特殊字符新密码
     */
    public function test_change_password_with_special_chars(): void
    {
        $oldPassword = 'old_password';
        $newPassword = 'N3w!P@$$w0rd#*&%';

        $admin = SysAdminModel::factory()->create([
            'password' => Hash::make($oldPassword),
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(ChangePassword::class);
        $action->handle($oldPassword, $newPassword);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertTrue(Hash::check($newPassword, $updatedAdmin->password));
    }

    /**
     * 测试修改密码 - 长密码
     */
    public function test_change_password_with_long_password(): void
    {
        $oldPassword = 'old_password';
        $newPassword = str_repeat('a', 100) . '1!A';

        $admin = SysAdminModel::factory()->create([
            'password' => Hash::make($oldPassword),
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(ChangePassword::class);
        $action->handle($oldPassword, $newPassword);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertTrue(Hash::check($newPassword, $updatedAdmin->password));
    }

    /**
     * 测试修改密码 - 中文字符密码
     */
    public function test_change_password_with_chinese_chars(): void
    {
        $oldPassword = 'old_password';
        $newPassword = '密码123';

        $admin = SysAdminModel::factory()->create([
            'password' => Hash::make($oldPassword),
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(ChangePassword::class);
        $action->handle($oldPassword, $newPassword);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertTrue(Hash::check($newPassword, $updatedAdmin->password));
    }

    /**
     * 测试修改密码 - 不影响其他字段
     */
    public function test_change_password_does_not_affect_other_fields(): void
    {
        $oldPassword = 'old_password';
        $newPassword = 'new_password';

        $admin = SysAdminModel::factory()->create([
            'password' => Hash::make($oldPassword),
            'username' => 'testadmin',
            'email' => 'test@example.com',
            'name' => '测试管理员',
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(ChangePassword::class);
        $action->handle($oldPassword, $newPassword);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertEquals('testadmin', $updatedAdmin->username);
        $this->assertEquals('test@example.com', $updatedAdmin->email);
        $this->assertEquals('测试管理员', $updatedAdmin->name);
    }

    /**
     * 测试修改密码 - 旧密码与新密码相同
     */
    public function test_change_password_same_as_old_password(): void
    {
        $password = 'same_password';

        $admin = SysAdminModel::factory()->create([
            'password' => Hash::make($password),
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(ChangePassword::class);
        $result = $action->handle($password, $password);

        $this->assertTrue($result);
        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertTrue(Hash::check($password, $updatedAdmin->password));
    }

    /**
     * 测试修改密码 - 空密码
     */
    public function test_change_password_with_empty_password(): void
    {
        $oldPassword = 'old_password';
        $newPassword = '';

        $admin = SysAdminModel::factory()->create([
            'password' => Hash::make($oldPassword),
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(ChangePassword::class);
        $result = $action->handle($oldPassword, $newPassword);

        $this->assertTrue($result);
        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertTrue(Hash::check('', $updatedAdmin->password));
    }

    /**
     * 测试修改密码 - 仅验证旧密码不更新新密码
     */
    public function test_change_password_only_verifies_old_password(): void
    {
        $oldPassword = 'old_password';
        $newPassword = 'new_password';

        $admin = SysAdminModel::factory()->create([
            'password' => Hash::make($oldPassword),
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(ChangePassword::class);
        $action->handle($oldPassword, $newPassword);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertFalse(Hash::check($oldPassword, $updatedAdmin->password));
    }

    /**
     * 测试修改密码 - 密码包含空格
     */
    public function test_change_password_with_spaces(): void
    {
        $oldPassword = 'old password';
        $newPassword = 'new password';

        $admin = SysAdminModel::factory()->create([
            'password' => Hash::make($oldPassword),
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(ChangePassword::class);
        $action->handle($oldPassword, $newPassword);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertTrue(Hash::check($newPassword, $updatedAdmin->password));
    }

    /**
     * 测试修改密码 - 数字密码
     */
    public function test_change_password_with_numeric_password(): void
    {
        $oldPassword = '123456';
        $newPassword = '654321';

        $admin = SysAdminModel::factory()->create([
            'password' => Hash::make($oldPassword),
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(ChangePassword::class);
        $action->handle($oldPassword, $newPassword);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertTrue(Hash::check($newPassword, $updatedAdmin->password));
    }
}
