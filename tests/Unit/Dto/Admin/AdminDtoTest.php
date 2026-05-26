<?php
declare(strict_types=1);

namespace Tests\Unit\Dto\Admin;

use App\Service\Admin\Manage\Dto\CreateAdminDto;
use App\Service\Admin\Manage\Dto\UpdateAdminDto;
use App\Service\Admin\Profile\Dto\UpdateProfileDto;
use App\Service\Admin\Profile\Dto\ChangePasswordDto;
use Tests\TestCase;

/**
 * Admin DTO 测试
 */
class AdminDtoTest extends TestCase
{
    public function test_create_admin_dto_from_array(): void
    {
        $data = [
            'username' => 'testuser',
            'password' => 'password123',
            'nickname' => 'Test User',
            'email' => 'test@example.com',
            'mobile' => '13800138000',
            'role_ids' => [1, 2, 3],
            'status' => 1,
        ];

        $dto = CreateAdminDto::fromArray($data);

        $this->assertEquals('testuser', $dto->username);
        $this->assertEquals('password123', $dto->password);
        $this->assertEquals('Test User', $dto->nickname);
        $this->assertEquals('test@example.com', $dto->email);
        $this->assertEquals('13800138000', $dto->mobile);
        $this->assertEquals([1, 2, 3], $dto->roleIds);
        $this->assertEquals(1, $dto->status);
    }

    public function test_create_admin_dto_with_defaults(): void
    {
        $data = [
            'username' => 'simpleuser',
            'password' => 'pass123',
        ];

        $dto = CreateAdminDto::fromArray($data);

        $this->assertEquals('simpleuser', $dto->username);
        $this->assertEquals('pass123', $dto->password);
        $this->assertNull($dto->nickname);
        $this->assertNull($dto->email);
        $this->assertNull($dto->mobile);
        $this->assertEquals([], $dto->roleIds);
        $this->assertEquals(1, $dto->status);
    }

    public function test_create_admin_dto_empty_role_ids(): void
    {
        $data = [
            'username' => 'noroleuser',
            'password' => 'pass123',
            'role_ids' => [],
        ];

        $dto = CreateAdminDto::fromArray($data);

        $this->assertIsArray($dto->roleIds);
        $this->assertEmpty($dto->roleIds);
    }

    public function test_update_admin_dto_from_array(): void
    {
        $data = [
            'id' => 1,
            'username' => 'updateduser',
            'nickname' => 'Updated User',
            'status' => 0,
            'role_ids' => [2, 4],
        ];

        $dto = UpdateAdminDto::fromArray($data);

        $this->assertEquals(1, $dto->id);
        $this->assertEquals('updateduser', $dto->username);
        $this->assertEquals('Updated User', $dto->nickname);
        $this->assertEquals(0, $dto->status);
        $this->assertEquals([2, 4], $dto->roleIds);
    }

    public function test_update_admin_dto_partial_update(): void
    {
        $data = [
            'id' => 1,
            'email' => 'newemail@example.com',
        ];

        $dto = UpdateAdminDto::fromArray($data);

        $this->assertEquals(1, $dto->id);
        $this->assertEquals('newemail@example.com', $dto->email);
        $this->assertNull($dto->username);
        $this->assertNull($dto->roleIds);
    }

    public function test_update_profile_dto_from_array(): void
    {
        $data = [
            'id' => 1,
            'nickname' => 'New Nickname',
            'email' => 'newemail@example.com',
            'mobile' => '13900139000',
        ];

        $dto = UpdateProfileDto::fromArray($data);

        $this->assertEquals('New Nickname', $dto->nickname);
        $this->assertEquals('newemail@example.com', $dto->email);
        $this->assertEquals('13900139000', $dto->mobile);
    }

    public function test_change_password_dto_from_array(): void
    {
        $data = [
            'id' => 1,
            'old_password' => 'oldpass123',
            'new_password' => 'newpass456',
            'confirm_password' => 'newpass456',
        ];

        $dto = ChangePasswordDto::fromArray($data);

        $this->assertEquals(1, $dto->id);
        $this->assertEquals('oldpass123', $dto->oldPassword);
        $this->assertEquals('newpass456', $dto->newPassword);
        $this->assertEquals('newpass456', $dto->confirmPassword);
    }

    public function test_change_password_dto_is_password_confirmed(): void
    {
        $dto = new ChangePasswordDto(
            id: 1,
            oldPassword: 'oldpass',
            newPassword: 'newpass',
            confirmPassword: 'newpass'
        );

        $this->assertTrue($dto->isPasswordConfirmed());
    }

    public function test_change_password_dto_password_not_confirmed(): void
    {
        $dto = new ChangePasswordDto(
            id: 1,
            oldPassword: 'oldpass',
            newPassword: 'newpass',
            confirmPassword: 'differentpass'
        );

        $this->assertFalse($dto->isPasswordConfirmed());
    }

    public function test_change_password_dto_null_confirm_password(): void
    {
        $dto = new ChangePasswordDto(
            id: 1,
            oldPassword: 'oldpass',
            newPassword: 'newpass',
            confirmPassword: null
        );

        // 当 confirmPassword 为 null 时，isPasswordConfirmed 应该返回 true
        $this->assertTrue($dto->isPasswordConfirmed());
    }

    public function test_create_admin_dto_to_array(): void
    {
        $dto = new CreateAdminDto(
            username: 'arraytest',
            password: 'testpass',
            nickname: 'Array Test',
            roleIds: [1, 2],
            status: 1
        );

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals('arraytest', $array['username']);
        $this->assertEquals('testpass', $array['password']);
        $this->assertEquals('Array Test', $array['nickname']);
        $this->assertEquals([1, 2], $array['roleIds']);
    }
}
