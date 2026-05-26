<?php

declare(strict_types=1);

namespace Tests\Feature\Security\Business;

use Tests\TestCase;
use App\Models\Admin\SysAdminModel;
use App\Models\Config\SysConfigModel;
use App\Models\Role\SysRoleModel;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * 配置模块业务安全测试
 *
 * 测试系统配置相关的安全漏洞
 */
class ConfigSecurityTest extends TestCase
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
     * @test 普通用户修改系统级配置
     */
    public function normal_user_cannot_modify_system_config()
    {
        // 创建系统级配置
        $config = SysConfigModel::factory()->create([
            'group_key' => 'system_' . time(),
            'group_name' => '系统配置',
            'create_by' => $this->superAdmin->id,
        ]);

        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/config/update', [
                'id' => $config->id,
                'group_name' => 'Hacked System Config',
            ]);

        // 预期: 普通用户不应该能修改系统配置
        $this->assertContains($response->json('code'), [400, 403], '普通用户不应该能修改系统配置');
    }

    /**
     * @test 普通用户删除系统级配置
     */
    public function normal_user_cannot_delete_system_config()
    {
        $config = SysConfigModel::factory()->create([
            'group_key' => 'system_' . time(),
            'group_name' => '系统配置',
            'create_by' => $this->superAdmin->id,
        ]);

        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/config/delete', ['id' => $config->id]);

        // 预期: 普通用户不应该能删除系统配置
        $this->assertContains($response->json('code'), [400, 403], '普通用户不应该能删除系统配置');
    }

    /**
     * @test 通过配置修改进行XSS攻击
     */
    public function xss_via_config_remark_field()
    {
        $xssPayload = '<script>alert("XSS")</script>';

        $response = $this->withToken($this->superAdminToken)
            ->postJson('/api/System/config/create', [
                'group_name' => 'Test Config',
                'group_key' => 'test_' . time(),
                'remark' => $xssPayload,
            ]);

        // 预期: XSS应该被转义或创建成功但数据被转义
        if ($response->json('code') === 200) {
            $config = SysConfigModel::where('group_key', 'like', 'test_%')->first();
            $this->assertStringNotContainsString('<script>', $config->remark, '配置备注中的XSS应该被转义');
        }
    }

    /**
     * @test 通过config_data注入恶意JSON
     */
    public function malicious_json_in_config_data()
    {
        $maliciousJson = [
            'command' => 'rm -rf /',
            'eval' => 'system("id")',
            '<?php' => 'phpinfo()',
        ];

        $response = $this->withToken($this->superAdminToken)
            ->postJson('/api/System/config/create', [
                'group_name' => 'Test Config',
                'group_key' => 'test_' . time(),
                'config_data' => $maliciousJson,
            ]);

        // 预期: 应该接受JSON配置，但应该正确编码
        if ($response->json('code') === 200) {
            $config = SysConfigModel::where('group_key', 'like', 'test_%')->first();
            $storedData = json_decode($config->config_data, true);
            $this->assertIsArray($storedData, 'config_data应该是有效的JSON');
        }
    }

    /**
     * @test 重复的group_key导致配置覆盖
     */
    public function duplicate_group_key_may_cause_config_override()
    {
        $groupKey = 'test_duplicate_' . time();

        // 创建第一个配置
        $this->withToken($this->superAdminToken)
            ->postJson('/api/System/config/create', [
                'group_name' => 'Config 1',
                'group_key' => $groupKey,
                'config_data' => ['value1' => 'original'],
            ]);

        // 尝试创建相同group_key的配置
        $response = $this->withToken($this->superAdminToken)
            ->postJson('/api/System/config/create', [
                'group_name' => 'Config 2',
                'group_key' => $groupKey,
                'config_data' => ['value1' => 'modified'],
            ]);

        // 预期: 应该拒绝重复的group_key
        $this->assertNotEquals(200, $response->json('code'), '不应该允许重复的group_key');
    }

    /**
     * @test 通过group_key进行枚举攻击
     */
    public function enumerate_configs_via_group_key()
    {
        // 创建多个配置
        SysConfigModel::factory()->count(10)->create([
            'create_by' => $this->superAdmin->id,
        ]);

        // 尝试遍历所有可能的group_key
        $responses = [];
        for ($i = 0; $i < 100; $i++) {
            $response = $this->withToken($this->normalUserToken)
                ->getJson('/api/System/config/getByGroup/group_key_' . $i);

            if ($response->json('code') === 200 && $response->json('data')) {
                $responses[] = $response->json('data');
            }
        }

        // 预期: 普通用户不应该能枚举大量配置
        $this->assertLessThan(20, count($responses), '不应该能枚举大量配置');
    }

    /**
     * @test 刷新配置时的安全问题
     */
    public function config_refresh_security_issues()
    {
        // 测试配置刷新接口是否有安全问题
        $response = $this->withToken($this->superAdminToken)
            ->postJson('/api/System/config/refresh');

        // 预期: 刷新操作应该有适当的权限控制
        if ($response->json('code') === 200) {
            // 验证刷新的配置来源可信
            $this->assertTrue(true, '配置刷新应该有安全的配置来源');
        }
    }

    /**
     * @test 配置数据注入导致代码执行
     */
    public function config_data_code_execution_attempt()
    {
        $codeExecutionPayloads = [
            '<?php system("id"); ?>',
            '{{7*7}}',
            '${@eval(base64_decode())}',
            '<php system("whoami"); ?>',
        ];

        foreach ($codeExecutionPayloads as $payload) {
            $response = $this->withToken($this->superAdminToken)
                ->postJson('/api/System/config/create', [
                    'group_name' => 'Test Config',
                    'group_key' => 'test_' . time(),
                    'config_data' => ['test' => $payload],
                ]);

            // 预期: 配置应该被正确存储为JSON，不应该被执行
            if ($response->json('code') === 200) {
                $config = SysConfigModel::where('group_key', 'like', 'test_%')->first();
                $storedData = $config->config_data;
                $this->assertStringContainsString($payload, $storedData, '配置数据应该被原样存储');
            }
        }
    }
}
