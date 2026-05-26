<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Ops\Session;

use Tests\TestCase;
use App\Service\Ops\Session\GetInfo;
use App\Models\Admin\SysAdminSessionsModel;
use App\Models\Admin\SysAdminModel;

class GetInfoTest extends TestCase
{
    protected int $adminId;

    protected function setUp(): void
    {
        parent::setUp();
        SysAdminSessionsModel::query()->delete();

        // 使用现有的管理员（ID=1）
        $admin = SysAdminModel::find(1);
        if (!$admin) {
            $admin = SysAdminModel::create([
                'id' => 1,
                'username' => 'admin',
                'name' => 'Administrator',
                'password' => bcrypt('123456'),
                'email' => 'admin@example.com',
                'is_admin' => 1,
                'status' => 1,
                'create_by' => 0,
                'update_by' => 0,
            ]);
        }
        $this->adminId = $admin->id;
    }

    public function test_handle_returns_session_info(): void
    {
        // 创建会话
        $session = SysAdminSessionsModel::factory()->create([
            'admin_id' => $this->adminId,
        ]);

        $action = app(GetInfo::class);
        $result = $action->handle($session->id);

        $this->assertInstanceOf(SysAdminSessionsModel::class, $result);
        $this->assertEquals($session->id, $result->id);
        $this->assertEquals($this->adminId, $result->admin_id);
    }

    public function test_handle_throws_exception_for_nonexistent_id(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('会话不存在');

        $action = app(GetInfo::class);
        $action->handle(999999);
    }

    public function test_handle_includes_admin_relation(): void
    {
        $session = SysAdminSessionsModel::factory()->create([
            'admin_id' => $this->adminId,
        ]);

        $action = app(GetInfo::class);
        $result = $action->handle($session->id);

        // 通过访问 admin 关联来加载它
        $result->admin;

        $this->assertEquals($this->adminId, $result->admin_id);
    }
}
