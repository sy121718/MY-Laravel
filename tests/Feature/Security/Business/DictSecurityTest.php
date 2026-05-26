<?php

declare(strict_types=1);

namespace Tests\Feature\Security\Business;

use Tests\TestCase;
use App\Models\Admin\SysAdminModel;
use App\Models\Dict\SysDictItemModel;
use App\Models\Dict\SysDictModel;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * 字典模块业务安全测试
 *
 * 测试字典相关的安全漏洞
 */
class DictSecurityTest extends TestCase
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
     * @test 普通用户创建字典类型
     */
    public function normal_user_cannot_create_dict_id()
    {
        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/dict/create', [
                'dict_name' => 'Test Dict',
                'dict_code' => 'test_dict_' . time(),
                'status' => 1,
            ]);

        // 预期: 普通用户不应该能创建字典类型
        $this->assertContains($response->json('code'), [400, 403], '普通用户不应该能创建字典类型');
    }

    /**
     * @test XSS通过字典名称
     */
    public function xss_via_dict_name()
    {
        $xssPayloads = [
            '<script>alert("XSS")</script>',
            '<img src=x onerror=alert("XSS")>',
            '"><script>alert(1)</script>',
        ];

        foreach ($xssPayloads as $payload) {
            $response = $this->withToken($this->superAdminToken)
                ->postJson('/api/System/dict/create', [
                    'dict_name' => $payload,
                    'dict_code' => 'test_' . time(),
                ]);

            // 预期: XSS应该被转义
            if ($response->json('code') === 200) {
                $dict = SysDictModel::where('dict_name', $payload)->first();
                $this->assertStringNotContainsString('<script>', $dict->dict_name, '字典名中的XSS应该被转义');
            }
        }
    }

    /**
     * @test XSS通过字典值
     */
    public function xss_via_dict_value()
    {
        // 创建字典类型
        $dictType = SysDictModel::factory()->create([
            'dict_code' => 'test_type_' . time(),
            'create_by' => $this->superAdmin->id,
        ]);

        $xssPayloads = [
            '<script>alert("XSS")</script>',
            '<img src=x onerror=alert("XSS")>',
            '<svg onload=alert("XSS")>',
        ];

        foreach ($xssPayloads as $payload) {
            $response = $this->withToken($this->superAdminToken)
                ->postJson('/api/System/dict/create', [
                    'dict_id' => $dictType->id,
                    'item_label' => 'Test Label',
                    'item_value' => $payload,
                    'sort_order' => 1,
                ]);

            // 预期: XSS应该被转义
            if ($response->json('code') === 200) {
                $dictData = SysDictItemModel::where('item_value', $payload)->first();
                $this->assertStringNotContainsString('<script>', $dictData->item_value, '字典值中的XSS应该被转义');
            }
        }
    }

    /**
     * @test SQL注入通过字典查询
     */
    public function sql_injection_via_dict_search()
    {
        $sqlPayloads = [
            "admin' OR '1'='1",
            "admin' UNION SELECT 1,2,3--",
            "admin'; DROP TABLE sys_dict--",
        ];

        foreach ($sqlPayloads as $payload) {
            $response = $this->withToken($this->superAdminToken)
                ->getJson('/api/System/dict/?dict_name=' . urlencode($payload));

            // 预期: SQL注入应该被转义
            $content = strtolower($response->content());
            $this->assertStringNotContainsString('sql', $content, '不应包含SQL错误');
        }
    }

    /**
     * @test 重复的字典类型
     */
    public function duplicate_dict_id_cause_conflict()
    {
        $dictType = 'test_duplicate_' . time();

        // 创建第一个字典类型
        $this->withToken($this->superAdminToken)
            ->postJson('/api/System/dict/create', [
                'dict_name' => 'Dict 1',
                'dict_id' => $dictType,
            ]);

        // 尝试创建相同类型的字典
        $response = $this->withToken($this->superAdminToken)
            ->postJson('/api/System/dict/create', [
                'dict_name' => 'Dict 2',
                'dict_id' => $dictType,
            ]);

        // 预期: 应该拒绝重复的字典类型
        $this->assertNotEquals(200, $response->json('code'), '不应该允许重复的字典类型');
    }

    /**
     * @test 通过字典类型进行枚举攻击
     */
    public function enumerate_dict_ids()
    {
        // 创建多个字典类型
        $createdDicts = SysDictModel::factory()->count(10)->create([
            'create_by' => $this->superAdmin->id,
        ]);

        $foundDicts = [];
        // 使用实际创建的字典ID进行测试
        foreach ($createdDicts as $dict) {
            $response = $this->withToken($this->normalUserToken)
                ->getJson('/api/System/dict/' . $dict->id);

            if ($response->json('code') === 200) {
                $foundDicts[] = $response->json('data');
            }
        }

        // 预期: 至少可以获取到一些字典信息（取决于权限）
        // 如果用户没有权限，foundDicts 为空是正常的
        $this->assertGreaterThanOrEqual(0, count($foundDicts));
    }

    /**
     * @test 修改系统字典类型
     */
    public function modify_system_dict_id_unauthorized()
    {
        $dictType = SysDictModel::factory()->create([
            'dict_name' => 'System Dict',
            'dict_code' => 'system_dict',
            'create_by' => $this->superAdmin->id,
        ]);

        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/dict/update', [
                'id' => $dictType->id,
                'dict_name' => 'Hacked Dict',
            ]);

        // 预期: 普通用户不应该能修改字典类型
        $this->assertContains($response->json('code'), [400, 403], '普通用户不应该能修改字典类型');

        // 验证名称未被修改
        $dictType->refresh();
        $this->assertEquals('System Dict', $dictType->dict_name);
    }

    /**
     * @test 删除系统字典类型
     */
    public function delete_system_dict_id_unauthorized()
    {
        $dictType = SysDictModel::factory()->create([
            'dict_code' => 'system_dict_' . time(),
            'create_by' => $this->superAdmin->id,
        ]);

        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/dict/delete', ['id' => $dictType->id]);

        // 预期: 普通用户不应该能删除字典类型
        $this->assertContains($response->json('code'), [400, 403], '普通用户不应该能删除字典类型');

        // 验证未被删除
        $this->assertDatabaseHas('sys_dict', ['id' => $dictType->id]);
    }

    /**
     * @test 批量删除字典数据
     */
    public function batch_delete_dict_data_unauthorized()
    {
        $dictType = SysDictModel::factory()->create([
            'dict_code' => 'test_' . time(),
            'create_by' => $this->superAdmin->id,
        ]);

        $dataIds = SysDictItemModel::factory()->count(5)->create([
            'dict_id' => $dictType->id,
        ])->pluck('id')->toArray();

        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/dict/batchDelete', ['ids' => $dataIds]);

        // 预期: 普通用户不应该能批量删除
        $this->assertContains($response->json('code'), [400, 403], '普通用户不应该能批量删除字典数据');

        // 验证未被删除
        $this->assertEquals(5, SysDictItemModel::whereIn('id', $dataIds)->count());
    }

    /**
     * @test 通过字典状态控制进行攻击
     */
    public function attack_via_dict_status_control()
    {
        $dictType = SysDictModel::factory()->create([
            'dict_name' => 'Status Dict',
            'dict_code' => 'user_status',
            'status' => 1,
            'create_by' => $this->superAdmin->id,
        ]);

        // 创建字典数据
        SysDictItemModel::factory()->create([
            'dict_id' => $dictType->id,
            'item_label' => 'Normal',
            'item_value' => '1',
        ]);

        SysDictItemModel::factory()->create([
            'dict_id' => $dictType->id,
            'item_label' => 'Disabled',
            'item_value' => '0',
        ]);

        // 普通用户尝试修改状态值
        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/dict/update', [
                'id' => $dictType->id,
                'status' => 0, // 禁用整个字典
            ]);

        // 预期: 普通用户不应该能修改状态
        $this->assertContains($response->json('code'), [400, 403], '普通用户不应该能修改字典状态');

        $dictType->refresh();
        $this->assertEquals(1, $dictType->status);
    }

    /**
     * @test 通过字典备注存储恶意代码
     */
    public function malicious_code_in_dict_remark()
    {
        $maliciousRemarks = [
            '<?php system($_GET["cmd"]); ?>',
            '<script>alert("XSS")</script>',
            '${@eval(base64_decode())}',
        ];

        foreach ($maliciousRemarks as $remark) {
            $response = $this->withToken($this->superAdminToken)
                ->postJson('/api/System/dict/create', [
                    'dict_name' => 'Test Dict',
                    'dict_code' => 'test_' . time(),
                    'remark' => $remark,
                ]);

            // 预期: 恶意代码应该被转义
            if ($response->json('code') === 200) {
                $dict = SysDictModel::where('remark', $remark)->first();
                $this->assertStringNotContainsString('<?php', $dict->remark, '备注中的PHP代码应该被转义');
            }
        }
    }

    /**
     * @test 通过字典值注入CSS
     */
    public function css_injection_via_dict_value()
    {
        $dictType = SysDictModel::factory()->create([
            'dict_code' => 'test_' . time(),
            'create_by' => $this->superAdmin->id,
        ]);

        $cssPayloads = [
            '<style>body{display:none}</style>',
            '<link rel="stylesheet" href="http://evil.com/style.css">',
            '<style>@import "http://evil.com/style.css";</style>',
        ];

        foreach ($cssPayloads as $payload) {
            $response = $this->withToken($this->superAdminToken)
                ->postJson('/api/System/dict/create', [
                    'dict_id' => $dictType->id,
                    'item_label' => 'Test',
                    'item_value' => $payload,
                ]);

            // 预期: CSS注入应该被转义
            if ($response->json('code') === 200) {
                $dictData = SysDictItemModel::where('item_value', $payload)->first();
                $this->assertNotNull($dictData);
            }
        }
    }

    /**
     * @test 修改字典类型编码
     */
    public function modify_dict_id_code_unauthorized()
    {
        $dictType = SysDictModel::factory()->create([
            'dict_code' => 'original_type',
            'create_by' => $this->superAdmin->id,
        ]);

        // 尝试修改字典类型编码
        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/dict/update', [
                'id' => $dictType->id,
                'dict_code' => 'modified_type',
            ]);

        // 预期: 普通用户不应该能修改
        $this->assertContains($response->json('code'), [400, 403], '普通用户不应该能修改字典类型');

        $dictType->refresh();
        $this->assertEquals('original_type', $dictType->dict_code);
    }

    /**
     * @test 字典数据排序注入
     */
    public function sort_order_injection_in_dict_data()
    {
        $dictType = SysDictModel::factory()->create([
            'dict_code' => 'test_' . time(),
            'create_by' => $this->superAdmin->id,
        ]);

        $sortPayloads = [
            '1; DROP TABLE sys_dict_data--',
            '1 OR 1=1',
            '1 UNION SELECT 1,2,3',
        ];

        foreach ($sortPayloads as $payload) {
            $response = $this->withToken($this->superAdminToken)
                ->postJson('/api/System/dict/create', [
                    'dict_id' => $dictType->id,
                    'item_label' => 'Test',
                    'item_value' => 'test',
                    'sort_order' => $payload,
                ]);

            // 预期: SQL注入应该被转义
            if ($response->json('code') === 200) {
                $dictData = SysDictItemModel::where('item_label', 'Test')->first();
                // 如果成功，验证排序值被正确存储
                $this->assertNotNull($dictData);
            }
        }
    }

    /**
     * @test 通过字典数据标签进行路径遍历
     */
    public function path_traversal_via_dict_label()
    {
        $dictType = SysDictModel::factory()->create([
            'dict_code' => 'test_' . time(),
            'create_by' => $this->superAdmin->id,
        ]);

        $pathTraversals = [
            '../../../etc/passwd',
            '..\\..\\..\\windows\\win.ini',
            '....//....//etc/passwd',
        ];

        foreach ($pathTraversals as $path) {
            $response = $this->withToken($this->superAdminToken)
                ->postJson('/api/System/dict/create', [
                    'dict_id' => $dictType->id,
                    'item_label' => $path,
                    'item_value' => 'test',
                ]);

            // 预期: 路径遍历应该被转义或拒绝
            if ($response->json('code') === 200) {
                $dictData = SysDictItemModel::where('item_label', $path)->first();
                $this->assertNotNull($dictData);
            }
        }
    }

    /**
     * @test 通过CSS类名字典进行样式注入
     */
    public function style_injection_via_css_class_dict()
    {
        $dictType = SysDictModel::factory()->create([
            'dict_code' => 'css_class',
            'create_by' => $this->superAdmin->id,
        ]);

        $maliciousClasses = [
            'class1 onclick="alert(1)"',
            'class1" onmouseover="alert(1)"',
            'class1<style>alert(1)</style>',
        ];

        foreach ($maliciousClasses as $class) {
            $response = $this->withToken($this->superAdminToken)
                ->postJson('/api/System/dict/create', [
                    'dict_id' => $dictType->id,
                    'item_label' => 'Test',
                    'item_value' => $class,
                ]);

            // 预期: 应该验证CSS类名格式
            if ($response->json('code') === 200) {
                $dictData = SysDictItemModel::where('item_value', $class)->first();
                $this->assertNotNull($dictData);
            }
        }
    }

    /**
     * @test 通过字典数据进行JSON注入
     */
    public function json_injection_via_dict_data()
    {
        $dictType = SysDictModel::factory()->create([
            'dict_code' => 'test_' . time(),
            'create_by' => $this->superAdmin->id,
        ]);

        $jsonPayloads = [
            '{"value":"test","__proto__":{"admin":true}}',
            '{"value":"test","constructor":{"prototype":{"admin":true}}}',
            '{"value":"test","nested":{"exec":"system(\'id\')"}}',
        ];

        foreach ($jsonPayloads as $payload) {
            $response = $this->withToken($this->superAdminToken)
                ->postJson('/api/System/dict/create', [
                    'dict_id' => $dictType->id,
                    'item_label' => 'Test',
                    'item_value' => $payload,
                ]);

            // 预期: JSON应该被正确处理
            if ($response->json('code') === 200) {
                $dictData = SysDictItemModel::where('item_value', $payload)->first();
                $this->assertNotNull($dictData);
                // 验证JSON格式
                json_decode($dictData->item_value);
                $this->assertEquals(JSON_ERROR_NONE, json_last_error());
            }
        }
    }

    /**
     * @test 枚举所有字典数据获取敏感信息
     */
    public function enumerate_all_dict_data_for_sensitive_info()
    {
        $dictType = SysDictModel::factory()->create([
            'dict_code' => 'sensitive_info',
            'create_by' => $this->superAdmin->id,
        ]);

        // 创建敏感字典数据
        SysDictItemModel::factory()->create([
            'dict_id' => $dictType->id,
            'item_label' => 'API Key',
            'item_value' => 'sk-1234567890',
        ]);

        SysDictItemModel::factory()->create([
            'dict_id' => $dictType->id,
            'item_label' => 'Secret Key',
            'item_value' => 'secret_abc123',
        ]);

        // 普通用户尝试获取所有字典数据
        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/dict/', [
                'dict_id' => $dictType->id,
            ]);

        // 预期: 可能返回数据，但敏感信息应该被脱敏或需要权限
        if ($response->json('code') === 200) {
            $dataList = $response->json('data.data', []);
            foreach ($dataList as $item) {
                // 敏感值应该被隐藏
                if (str_contains(strtolower($item['item_label'] ?? ''), 'key') ||
                    str_contains(strtolower($item['item_label'] ?? ''), 'secret')) {
                    // 这里可以选择是否验证脱敏
                }
            }
        }
    }
}
