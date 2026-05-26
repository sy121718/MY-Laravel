<?php

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\Admin\SysAdminModel;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;

class PasswordSecurityTest extends TestCase
{
    private $user1;
    private $user1Token;
    private $user2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user1 = SysAdminModel::factory()->create(['is_admin' => 0]);
        $this->user1Token = JWTAuth::fromUser($this->user1);
        $this->user2 = SysAdminModel::factory()->create();
    }

    /**
     * @test 重置他人密码无需验证
     */
    public function user_can_reset_other_users_password_without_verification()
    {
        $oldPassword = $this->user2->password;

        $response = $this->withToken($this->user1Token)
            ->postJson('/api/System/manage/resetPassword', [
                'admin_id' => $this->user2->id,
                'new_password' => 'newpassword123',
            ]);

        // 检查响应体中的 code 字段（业务状态码）
        $this->assertEquals(403, $response->json('code'), '用户不应该能重置他人密码');
        $this->assertEquals(false, $response->json('success'), '请求应该失败');

        // 验证密码未被修改
        $this->user2->refresh();
        $this->assertEquals($oldPassword, $this->user2->password, '密码不应该被修改');
    }

    /**
     * @test 弱密码被接受
     */
    public function weak_password_is_accepted()
    {
        $weakPasswords = [
            '123456',
            'password',
            'admin123',
            'qwerty',
        ];

        foreach ($weakPasswords as $weakPassword) {
            $response = $this->withToken($this->user1Token)
                ->postJson('/api/System/profile/changePassword', [
                    'old_password' => 'password',
                    'new_password' => $weakPassword,
                    'confirm_password' => $weakPassword,
                ]);

            // 预期: 弱密码应该被拒绝
            // 当前可能被接受（需要加强密码策略）
            if ($response->json('success') === true) {
                $this->fail("弱密码 '{$weakPassword}' 不应该被接受");
            }
        }
    }
}
