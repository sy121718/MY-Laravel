<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Admin\Profile;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Admin\Profile\UpdateProfile;
use App\Models\Admin\SysAdminModel;
use Illuminate\Support\Facades\Auth;
use Mockery;

/**
 * 更新管理员个人信息单元测试
 */
class UpdateProfileTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * 测试更新个人信息成功
     */
    public function test_update_profile_success(): void
    {
        $admin = SysAdminModel::factory()->create([
            'name' => '旧昵称',
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(UpdateProfile::class);
        $result = $action->handle([
            'name' => '新昵称',
        ]);

        $this->assertTrue($result);
        $this->assertDatabaseHas('sys_admin', [
            'id' => $admin->id,
            'name' => '新昵称',
        ]);
    }

    /**
     * 测试更新个人信息 - 用户未登录
     */
    public function test_update_profile_not_logged_in_throws_exception(): void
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

        $action = app(UpdateProfile::class);
        $action->handle([
            'name' => '新昵称',
        ]);
    }

    /**
     * 测试更新个人信息 - 更新昵称
     */
    public function test_update_profile_name(): void
    {
        $admin = SysAdminModel::factory()->create([
            'name' => '旧昵称',
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(UpdateProfile::class);
        $action->handle([
            'name' => '新昵称',
        ]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertEquals('新昵称', $updatedAdmin->name);
    }

    /**
     * 测试更新个人信息 - 更新邮箱(唯一)
     */
    public function test_update_profile_email_unique(): void
    {
        $admin = SysAdminModel::factory()->create([
            'email' => 'old@example.com',
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(UpdateProfile::class);
        $result = $action->handle([
            'email' => 'new@example.com',
        ]);

        $this->assertTrue($result);
        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertEquals('new@example.com', $updatedAdmin->email);
    }

    /**
     * 测试更新个人信息 - 邮箱重复
     */
    public function test_update_profile_duplicate_email_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('邮箱已被占用');

        $admin1 = SysAdminModel::factory()->create(['email' => 'admin1@example.com']);
        $admin2 = SysAdminModel::factory()->create(['email' => 'admin2@example.com']);

        $this->actingAs($admin2, 'admin');

        $action = app(UpdateProfile::class);
        $action->handle([
            'email' => 'admin1@example.com',
        ]);
    }

    /**
     * 测试更新个人信息 - 相同邮箱不报错
     */
    public function test_update_profile_same_email_no_error(): void
    {
        $admin = SysAdminModel::factory()->create([
            'email' => 'test@example.com',
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(UpdateProfile::class);
        $result = $action->handle([
            'email' => 'test@example.com',
        ]);

        $this->assertTrue($result);
    }

    /**
     * 测试更新个人信息 - 更新手机号(唯一)
     */
    public function test_update_profile_phone_unique(): void
    {
        $admin = SysAdminModel::factory()->create([
            'phone' => '13800138000',
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(UpdateProfile::class);
        $result = $action->handle([
            'phone' => '13900139000',
        ]);

        $this->assertTrue($result);
        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertEquals('13900139000', $updatedAdmin->phone);
    }

    /**
     * 测试更新个人信息 - 手机号重复
     */
    public function test_update_profile_duplicate_phone_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('手机号已被占用');

        $admin1 = SysAdminModel::factory()->create(['phone' => '13800138000']);
        $admin2 = SysAdminModel::factory()->create(['phone' => '13900139000']);

        $this->actingAs($admin2, 'admin');

        $action = app(UpdateProfile::class);
        $action->handle([
            'phone' => '13800138000',
        ]);
    }

    /**
     * 测试更新个人信息 - 相同手机号不报错
     */
    public function test_update_profile_same_phone_no_error(): void
    {
        $admin = SysAdminModel::factory()->create([
            'phone' => '13800138000',
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(UpdateProfile::class);
        $result = $action->handle([
            'phone' => '13800138000',
        ]);

        $this->assertTrue($result);
    }

    /**
     * 测试更新个人信息 - 更新头像
     */
    public function test_update_profile_avatar(): void
    {
        $admin = SysAdminModel::factory()->create([
            'avatar' => 'https://example.com/old.jpg',
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(UpdateProfile::class);
        $action->handle([
            'avatar' => 'https://example.com/new.jpg',
        ]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertEquals('https://example.com/new.jpg', $updatedAdmin->avatar);
    }

    /**
     * 测试更新个人信息 - 多个字段同时更新
     */
    public function test_update_profile_multiple_fields(): void
    {
        $admin = SysAdminModel::factory()->create([
            'name' => '旧昵称',
            'email' => 'old@example.com',
            'phone' => '13800138000',
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(UpdateProfile::class);
        $action->handle([
            'name' => '新昵称',
            'email' => 'new@example.com',
            'phone' => '13900139000',
        ]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertEquals('新昵称', $updatedAdmin->name);
        $this->assertEquals('new@example.com', $updatedAdmin->email);
        $this->assertEquals('13900139000', $updatedAdmin->phone);
    }

    /**
     * 测试更新个人信息 - 空邮箱
     */
    public function test_update_profile_with_null_email(): void
    {
        $admin = SysAdminModel::factory()->create([
            'email' => 'test@example.com',
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(UpdateProfile::class);
        $action->handle([
            'email' => null,
        ]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertNull($updatedAdmin->email);
    }

    /**
     * 测试更新个人信息 - 空手机号
     */
    public function test_update_profile_with_null_phone(): void
    {
        $admin = SysAdminModel::factory()->create([
            'phone' => '13800138000',
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(UpdateProfile::class);
        $action->handle([
            'phone' => null,
        ]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertNull($updatedAdmin->phone);
    }

    /**
     * 测试更新个人信息 - 不更新其他用户
     */
    public function test_update_profile_does_not_affect_other_users(): void
    {
        $admin1 = SysAdminModel::factory()->create([
            'name' => '管理员1',
        ]);

        $admin2 = SysAdminModel::factory()->create([
            'name' => '管理员2',
        ]);

        $this->actingAs($admin1, 'admin');

        $action = app(UpdateProfile::class);
        $action->handle([
            'name' => '新昵称',
        ]);

        $admin2Fresh = SysAdminModel::find($admin2->id);
        $this->assertEquals('管理员2', $admin2Fresh->name);
    }

    /**
     * 测试更新个人信息 - 不影响用户名和密码
     */
    public function test_update_profile_does_not_change_username_or_password(): void
    {
        $admin = SysAdminModel::factory()->create([
            'username' => 'testadmin',
            'password' => 'hashed_password',
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(UpdateProfile::class);
        $action->handle([
            'name' => '新昵称',
        ]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertEquals('testadmin', $updatedAdmin->username);
        $this->assertEquals('hashed_password', $updatedAdmin->password);
    }

    /**
     * 测试更新个人信息 - 特殊字符昵称
     */
    public function test_update_profile_with_special_chars_in_name(): void
    {
        $admin = SysAdminModel::factory()->create([
            'name' => '旧昵称',
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(UpdateProfile::class);
        $action->handle([
            'name' => '新昵称@#$%',
        ]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertEquals('新昵称@#$%', $updatedAdmin->name);
    }

    /**
     * 测试更新个人信息 - 中文昵称
     */
    public function test_update_profile_with_chinese_name(): void
    {
        $admin = SysAdminModel::factory()->create([
            'name' => '旧昵称',
        ]);

        $this->actingAs($admin, 'admin');

        $action = app(UpdateProfile::class);
        $action->handle([
            'name' => '中文昵称测试',
        ]);

        $updatedAdmin = SysAdminModel::find($admin->id);
        $this->assertEquals('中文昵称测试', $updatedAdmin->name);
    }
}
