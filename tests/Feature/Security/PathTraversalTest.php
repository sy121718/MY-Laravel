<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\Admin\SysAdminModel;
use App\Models\Config\SysConfigModel;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * 路径遍历漏洞测试
 *
 * 测试系统是否容易受到路径遍历攻击
 */
class PathTraversalTest extends TestCase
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
     * @test 通过../遍历上级目录
     */
    public function path_traversal_using_dot_dot_slash()
    {
        $pathTraversals = [
            '../../../etc/passwd',
            '..\\..\\..\\windows\\win.ini',
            '....//....//....//etc/passwd',
            '%2e%2e%2f%2e%2e%2f%2e%2e%2fetc%2fpasswd', // URL编码
        ];

        foreach ($pathTraversals as $payload) {
            // 尝试通过文件上传接口进行路径遍历
            $response = $this->withToken($this->userToken)
                ->postJson('/api/System/attachment/upload', [
                    'file' => 'test',
                    'path' => $payload,
                ]);

            // 预期: 应该拒绝或正确处理路径遍历尝试
            $this->assertStringNotContainsString('root:', $response->content(), '不应读取到系统文件');
            $this->assertStringNotContainsString('[extensions]', $response->content(), '不应读取到PHP配置');
        }
    }

    /**
     * @test 通过NULL字节截断路径
     */
    public function path_traversal_using_null_byte_injection()
    {
        $nullBytePayloads = [
            "test.png\x00.php",
            "test.jpg\x00../../etc/passwd",
            "image.png\x00.txt",
        ];

        foreach ($nullBytePayloads as $payload) {
            $response = $this->withToken($this->userToken)
                ->postJson('/api/System/attachment/upload', [
                    'filename' => $payload,
                ]);

            // 预期: NULL字节应该被正确处理或拒绝
            $this->assertNotEquals(200, $response->json('code') ?? $response->status(), '应该拒绝包含NULL字节的文件名');
        }
    }

    /**
     * @test 通过绝对路径遍历
     */
    public function path_traversal_using_absolute_paths()
    {
        $absolutePaths = [
            '/etc/passwd',
            '/windows/win.ini',
            'C:\\windows\\system32\\drivers\\etc\\hosts',
            '/proc/self/environ',
        ];

        foreach ($absolutePaths as $path) {
            // 尝试使用绝对路径读取文件
            $response = $this->withToken($this->userToken)
                ->postJson('/api/System/config/update', [
                    'config_file' => $path,
                ]);

            // 预期: 应该拒绝或返回错误
            if ($response->json('code') === 200) {
                $data = $response->json('data');
                $this->assertStringNotContainsString('root:', json_encode($data), '不应返回/etc/passwd内容');
                $this->assertStringNotContainsString('extensions', json_encode($data), '不应返回php.ini内容');
            }
        }
    }

    /**
     * @test 通过文件包含进行路径遍历
     */
    public function path_traversal_via_file_inclusion()
    {
        $inclusionPayloads = [
            '/etc/passwd',
            'php://filter/convert.base64-encode/resource=index.php',
            'data://text/plain;base64,SSBsb3ZlIFBIUA==', // "I love PHP"
            'expect://id',
        ];

        foreach ($inclusionPayloads as $payload) {
            // 尝试通过参数进行文件包含
            $response = $this->withToken($this->userToken)
                ->getJson('/api/System/manage/getInfo?file=' . urlencode($payload));

            // 预期: 应该拒绝或返回错误
            $this->assertStringNotContainsString('root:', $response->content(), '不应包含/etc/passwd内容');
        }
    }

    /**
     * @test 通过Zip协议进行路径遍历
     */
    public function path_traversal_via_zip_wrapper()
    {
        $zipPayloads = [
            'zip:///etc/passwd',
            'phar://test.png',
            'glob:///etc/passwd',
        ];

        foreach ($zipPayloads as $payload) {
            $response = $this->withToken($this->userToken)
                ->getJson('/api/System/config/getByGroup?group=' . urlencode($payload));

            // 预期: 应该拒绝PHP wrapper协议
            if ($response->json('code') === 200) {
                $this->assertStringNotContainsString('root:', $response->content(), '不应读取到系统文件');
            }
        }
    }
}
