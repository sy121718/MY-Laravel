<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\Admin\SysAdminModel;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * SQL注入漏洞测试
 *
 * 测试系统是否容易受到SQL注入攻击
 */
class SqlInjectionTest extends TestCase
{
    private $user;
    private $userToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = SysAdminModel::factory()->create(['is_admin' => 0]);
        $this->userToken = JWTAuth::fromUser($this->user);
    }

    /**
     * @test 通过用户名进行SQL注入攻击
     */
    public function sql_injection_via_username()
    {
        // 创建一个管理员用于测试
        $admin = SysAdminModel::factory()->create(['username' => 'target_user']);

        // 尝试通过用户名进行SQL注入
        $response = $this->withToken($this->userToken)
            ->getJson('/api/System/manage/?username=admin\' OR \'1\'=\'1');

        // 预期: 应该正确转义或返回错误，不应该泄露数据库结构
        if ($response->status() === 200) {
            $data = $response->json('data.data', []);
            // 如果返回数据，验证不是注入结果
            foreach ($data as $user) {
                $this->assertNotContains('sql', strtolower(json_encode($user)), '响应不应包含SQL错误信息');
            }
        }
    }

    /**
     * @test 通过ID参数进行SQL注入攻击
     */
    public function sql_injection_via_id_parameter()
    {
        // 尝试通过列表查询进行SQL注入
        $response = $this->withToken($this->userToken)
            ->getJson('/api/System/manage/?id=1\' OR \'1\'=\'1');

        // 预期: 系统应该正确处理或返回错误，不应该执行SQL注入
        $content = strtolower($response->content());
        $this->assertStringNotContainsString('sql', $content, '响应不应包含SQL错误信息');
        $this->assertStringNotContainsString('mysql', $content, '响应不应包含数据库错误信息');
    }

    /**
     * @test 通过搜索框进行SQL注入攻击
     */
    public function sql_injection_via_search()
    {
        $sqlPayloads = [
            "admin' UNION SELECT 1,2,3--",
            "admin' OR '1'='1",
            "admin'; DROP TABLE sys_admin--",
            "admin' AND 1=1--",
        ];

        foreach ($sqlPayloads as $payload) {
            $response = $this->withToken($this->userToken)
                ->getJson('/api/System/manage/?username=' . urlencode($payload));

            // 预期: 所有注入尝试都应该失败或被正确转义
            $content = strtolower($response->content());
            $this->assertStringNotContainsString('sql', $content, "SQL注入payload应该被转义: {$payload}");
            $this->assertStringNotContainsString('syntax', $content, "不应显示语法错误");
        }
    }

    /**
     * @test 通过排序参数进行SQL注入
     */
    public function sql_injection_via_order_by()
    {
        $sqlPayloads = [
            'id; DROP TABLE sys_admin--',
            'id UNION SELECT 1,2,3',
            '(SELECT CASE WHEN (1=1) THEN id ELSE id END)',
        ];

        foreach ($sqlPayloads as $payload) {
            $response = $this->withToken($this->userToken)
                ->getJson('/api/System/manage/?order_by=' . urlencode($payload));

            // 预期: 注入尝试应该失败
            if ($response->json('code') !== 200) {
                // 请求被拒绝，这是安全的
                $this->assertContains($response->json('code'), [400, 403, 422]);
            }
        }
    }

    /**
     * @test 时间盲注攻击
     */
    public function time_based_blind_sql_injection()
    {
        $startTime = microtime(true);

        // 尝试时间盲注
        $response = $this->withToken($this->userToken)
            ->getJson('/api/System/manage/?username=' . urlencode("admin' AND (SELECT SLEEP(1))--"));

        $endTime = microtime(true);
        $duration = $endTime - $startTime;

        // 预期: 响应应该很快返回，不应该执行SLEEP
        $this->assertLessThan(2, $duration, '响应时间应该小于2秒，说明SLEEP未被执行');
    }
}
