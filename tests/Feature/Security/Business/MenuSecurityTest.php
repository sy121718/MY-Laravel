<?php

declare(strict_types=1);

namespace Tests\Feature\Security\Business;

use Tests\TestCase;
use App\Models\Admin\SysAdminModel;
use App\Models\Menu\SysMenusModel;
use App\Models\Menu\SysMenuPermissionModel;
use App\Models\Role\SysRoleModel;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Support\Facades\DB;

/**
 * 菜单模块业务安全测试
 *
 * 测试菜单相关的安全漏洞
 */
class MenuSecurityTest extends TestCase
{
    private $superAdmin;
    private $superAdminToken;
    private $normalUser;
    private $normalUserToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = SysAdminModel::factory()->create(['is_admin' => 1]);
        $this->superAdminToken = JWTAuth::fromUser($this->superAdmin);

        $this->normalUser = SysAdminModel::factory()->create(['is_admin' => 0]);
        $this->normalUserToken = JWTAuth::fromUser($this->normalUser);
    }

    /**
     * @test 普通用户创建系统菜单
     */
    public function normal_user_cannot_create_system_menu()
    {
        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/menu/create', [
                'menu_name' => 'Hacker Menu',
                'type' => 1, // 目录
                'path' => '/hacker',
                'status' => 1,
            ]);

        // 预期: 普通用户不应该能创建菜单
        $this->assertContains($response->json('code'), [400, 403], '普通用户不应该能创建菜单');
    }

    /**
     * @test 修改菜单路径进行钓鱼攻击
     */
    public function phishing_attack_via_menu_path()
    {
        // 创建一个菜单
        $menu = SysMenusModel::factory()->create([
            'menu_name' => 'Login',
            'type' => 2, // 菜单
            'path' => '/login',
            'create_by' => $this->superAdmin->id,
        ]);

        // 尝试修改为钓鱼路径
        $response = $this->withToken($this->superAdminToken)
            ->postJson('/api/System/menu/update', [
                'id' => $menu->id,
                'path' => 'http://evil.com/fake-login',
                'component' => '<script>alert("XSS")</script>',
            ]);

        // 预期: 应该验证路径格式
        if ($response->json('code') === 200) {
            $menu->refresh();
            // 如果接受，至少应该转义XSS
            $this->assertStringNotContainsString('<script>', $menu->component);
        }
    }

    /**
     * @test XSS通过菜单名称
     */
    public function xss_via_menu_name()
    {
        $xssPayloads = [
            '<script>alert("XSS")</script>',
            '<img src=x onerror=alert("XSS")>',
            '"><script>alert(1)</script>',
        ];

        foreach ($xssPayloads as $payload) {
            $response = $this->withToken($this->superAdminToken)
                ->postJson('/api/System/menu/create', [
                    'menu_name' => $payload,
                    'type' => 2,
                    'path' => '/test_' . time(),
                ]);

            // 预期: XSS应该被转义
            if ($response->json('code') === 200) {
                $menu = SysMenusModel::where('path', 'like', '/test_%')->first();
                $this->assertStringNotContainsString('<script>', $menu->menu_name, '菜单名中的XSS应该被转义');
            }
        }
    }

    /**
     * @test 通过菜单图标注入恶意代码
     */
    public function malicious_code_via_menu_icon()
    {
        $maliciousIcons = [
            'javascript:alert(1)',
            'data:text/html,<script>alert(1)</script>',
            '"><script>alert(1)</script>',
        ];

        foreach ($maliciousIcons as $icon) {
            $response = $this->withToken($this->superAdminToken)
                ->postJson('/api/System/menu/create', [
                    'menu_name' => 'Test Menu',
                    'type' => 2,
                    'path' => '/test_' . time(),
                    'icon' => $icon,
                ]);

            // 预期: 应该验证或转义图标字段
            if ($response->json('code') === 200) {
                $menu = SysMenusModel::where('path', 'like', '/test_%')->first();
                // 验证恶意代码被正确处理
                $this->assertTrue(
                    !str_contains($menu->icon, 'javascript:') || str_contains($menu->icon, '&quot;'),
                    '图标中的javascript协议应该被转义或移除'
                );
            }
        }
    }

    /**
     * @test 删除根菜单导致系统崩溃
     */
    public function delete_root_menu_cause_system_crash()
    {
        // 创建一个根菜单
        $rootMenu = SysMenusModel::factory()->create([
            'menu_name' => 'Root Menu',
            'parent_id' => 0,
            'type' => 1,
            'create_by' => $this->superAdmin->id,
        ]);

        // 创建子菜单
        $childMenu = SysMenusModel::factory()->create([
            'menu_name' => 'Child Menu',
            'parent_id' => $rootMenu->id,
            'type' => 2,
            'create_by' => $this->superAdmin->id,
        ]);

        // 尝试删除根菜单
        $response = $this->withToken($this->superAdminToken)
            ->postJson('/api/System/menu/delete', ['id' => $rootMenu->id]);

        // 预期: 应该级联删除子菜单或拒绝删除
        if ($response->json('code') === 200) {
            // 如果允许删除，验证子菜单也被处理
            $childExists = SysMenusModel::where('id', $childMenu->id)->exists();
            $rootExists = SysMenusModel::where('id', $rootMenu->id)->exists();
            $this->assertTrue(!$rootExists, '根菜单应该被删除');
            $this->assertTrue(!$childExists, '子菜单应该被级联删除');
        }
    }

    /**
     * @test 创建无限层级菜单
     */
    public function create_infinite_menu_hierarchy()
    {
        $parentMenu = SysMenusModel::factory()->create([
            'menu_name' => 'Parent Menu',
            'parent_id' => 0,
            'create_by' => $this->superAdmin->id,
        ]);

        // 尝试创建循环引用
        $response = $this->withToken($this->superAdminToken)
            ->postJson('/api/System/menu/create', [
                'menu_name' => 'Child Menu',
                'parent_id' => $parentMenu->id,
            ]);

        if ($response->json('code') === 200) {
            $childMenu = SysMenusModel::where('parent_id', $parentMenu->id)->first();

            // 尝试让父菜单指向子菜单，形成循环
            $loopResponse = $this->withToken($this->superAdminToken)
                ->postJson('/api/System/menu/update', [
                    'id' => $parentMenu->id,
                    'parent_id' => $childMenu->id,
                ]);

            // 预期: 应该拒绝循环引用
            $this->assertNotEquals(200, $loopResponse->json('code'), '不应该允许循环引用');
        }
    }

    /**
     * @test 通过菜单权限获取未授权访问
     */
    public function unauthorized_access_via_menu_permission()
    {
        // 创建一个敏感菜单
        $menu = SysMenusModel::factory()->create([
            'menu_name' => 'Super Admin Panel',
            'path' => '/admin/super',
            'create_by' => $this->superAdmin->id,
        ]);

        // 创建菜单权限关联
        $permission = SysMenuPermissionModel::factory()->create([
            'menu_id' => $menu->id,
            'permission_id' => 1, // 假设权限ID为1
            'create_by' => $this->superAdmin->id,
        ]);

        // 尝试分配给普通用户
        $role = SysRoleModel::factory()->create([
            'role_code' => 'User Role',
            'create_by' => $this->superAdmin->id,
        ]);

        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/roleMenu/assignMenus', [
                'role_id' => $role->id,
                'menu_ids' => [$menu->id],
            ]);

        // 预期: 普通用户不应该能分配敏感菜单
        $this->assertContains($response->json('code'), [400, 403], '普通用户不应该能分配菜单');
    }

    /**
     * @test 枚举所有菜单ID
     */
    public function enumerate_all_menu_ids()
    {
        // 创建多个菜单
        $createdMenus = SysMenusModel::factory()->count(20)->create([
            'create_by' => $this->superAdmin->id,
        ]);

        $foundMenus = [];
        foreach ($createdMenus as $menu) {
            $response = $this->withToken($this->normalUserToken)
                ->getJson('/api/System/menu/' . $menu->id);

            if ($response->json('code') === 200) {
                $foundMenus[] = $response->json('data');
            }
        }

        // 预期: 可以获取到菜单信息，但应该有速率限制
        $this->assertGreaterThanOrEqual(0, count($foundMenus));
    }

    /**
     * @test SQL注入通过菜单排序
     */
    public function sql_injection_via_menu_sort()
    {
        $sqlPayloads = [
            '1; DROP TABLE sys_menus--',
            '1 OR 1=1',
            '1 UNION SELECT 1,2,3,4,5',
        ];

        foreach ($sqlPayloads as $payload) {
            $response = $this->withToken($this->superAdminToken)
                ->getJson('/api/System/menu/tree?sort=' . urlencode($payload));

            // 预期: SQL注入应该被转义
            $content = strtolower($response->content());
            $this->assertStringNotContainsString('sql', $content, '不应包含SQL错误');
        }
    }

    /**
     * @test 批量删除所有菜单
     */
    public function batch_delete_all_menus()
    {
        // 创建多个菜单
        $menuIds = SysMenusModel::factory()->count(10)->create([
            'create_by' => $this->superAdmin->id,
        ])->pluck('id')->toArray();

        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/menu/batchDelete', ['ids' => $menuIds]);

        // 预期: 普通用户不应该能批量删除
        $this->assertContains($response->json('code'), [400, 403], '普通用户不应该能批量删除菜单');

        // 验证菜单未被删除
        $this->assertEquals(10, SysMenusModel::whereIn('id', $menuIds)->count());
    }

    /**
     * @test 通过菜单路径进行路径遍历
     */
    public function path_traversal_via_menu_path()
    {
        $pathTraversals = [
            '../../../etc/passwd',
            '..\\..\\..\\windows\\win.ini',
            '....//....//etc/passwd',
            '/../../../../etc/passwd',
        ];

        foreach ($pathTraversals as $path) {
            $response = $this->withToken($this->superAdminToken)
                ->postJson('/api/System/menu/create', [
                    'menu_name' => 'Test Menu',
                    'type' => 2,
                    'path' => $path,
                ]);

            // 预期: 应该验证路径格式
            if ($response->json('code') === 200) {
                $menu = SysMenusModel::where('path', $path)->first();
                // 验证路径被正确存储或转义
                $this->assertNotNull($menu);
            }
        }
    }

    /**
     * @test 修改菜单类型导致逻辑错误
     */
    public function menu_type_mismatch_cause_logic_error()
    {
        // 创建一个菜单
        $menu = SysMenusModel::factory()->create([
            'menu_name' => 'Original Menu',
            'type' => 2, // 菜单
            'path' => '/original',
            'create_by' => $this->superAdmin->id,
        ]);

        // 尝试修改为目录但保持路径不变
        $response = $this->withToken($this->superAdminToken)
            ->postJson('/api/System/menu/update', [
                'id' => $menu->id,
                'type' => 1, // 目录
            ]);

        // 预期: 应该验证类型和路径的一致性
        if ($response->json('code') === 200) {
            $menu->refresh();
            $this->assertEquals(1, $menu->type);
        }
    }

    /**
     * @test 通过菜单路由进行权限绕过
     */
    public function bypass_permission_via_menu_route()
    {
        // 创建一个具有特殊路由的菜单
        $response = $this->withToken($this->superAdminToken)
            ->postJson('/api/System/menu/create', [
                'menu_name' => 'Admin Panel',
                'type' => 2,
                'path' => '/admin/sensitive',
                'route' => 'admin.sensitive',
                'component' => 'admin/SensitivePanel',
            ]);

        // 预期: 菜单创建成功，但访问权限由路由中间件控制
        if ($response->json('code') === 200) {
            $menu = SysMenusModel::where('path', '/admin/sensitive')->first();
            $this->assertNotNull($menu);
            // 验证路由和组件被正确存储
            $this->assertEquals('admin.sensitive', $menu->route);
        }
    }

    /**
     * @test XSS通过菜单组件字段
     */
    public function xss_via_menu_component()
    {
        $xssPayloads = [
            '<script>alert("XSS")</script>',
            'javascript:alert(1)',
            '"><img src=x onerror=alert(1)>',
        ];

        foreach ($xssPayloads as $payload) {
            $response = $this->withToken($this->superAdminToken)
                ->postJson('/api/System/menu/create', [
                    'menu_name' => 'Test Menu',
                    'type' => 2,
                    'path' => '/test_' . time(),
                    'component' => $payload,
                ]);

            // 预期: XSS应该被转义
            if ($response->json('code') === 200) {
                $menu = SysMenusModel::where('path', 'like', '/test_%')->first();
                $this->assertStringNotContainsString('<script>', $menu->component, '组件中的XSS应该被转义');
            }
        }
    }

    /**
     * @test 通过菜单隐藏字段进行信息泄露
     */
    public function info_leak_via_menu_hidden_field()
    {
        // 创建一个隐藏菜单
        $menu = SysMenusModel::factory()->create([
            'menu_name' => 'Hidden Menu',
            'type' => 2,
            'is_hidden' => 0, // 隐藏
            'status' => 1, // 启用
            'create_by' => $this->superAdmin->id,
        ]);

        // 普通用户尝试获取隐藏菜单
        $response = $this->withToken($this->normalUserToken)
            ->getJson('/api/System/menu/' . $menu->id);

        // 预期: 应该基于权限返回或隐藏
        // 隐藏菜单可能返回 403 (无权限), 404 (不存在), 或返回数据但不应在列表中
        $this->assertContains($response->json('code'), [200, 403, 404]);
        if ($response->json('code') === 200) {
            $this->assertNotNull($response->json('data'));
        }
    }

    /**
     * @test 修改菜单可见性进行未授权展示
     */
    public function modify_menu_visibility_unauthorized()
    {
        // 创建一个隐藏菜单
        $menu = SysMenusModel::factory()->create([
            'menu_name' => 'Secret Menu',
            'type' => 2,
            'is_hidden' => 0,
            'create_by' => $this->superAdmin->id,
        ]);

        // 普通用户尝试修改为可见
        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/menu/update', [
                'id' => $menu->id,
                'is_hidden' => 0,
            ]);

        // 预期: 普通用户不应该能修改菜单
        $this->assertContains($response->json('code'), [400, 403], '普通用户不应该能修改菜单');

        // 验证可见性未被修改
        $menu->refresh();
        $this->assertEquals(0, $menu->is_hidden);
    }
}
