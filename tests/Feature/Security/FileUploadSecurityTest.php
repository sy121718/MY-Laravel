<?php

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\Admin\SysAdminModel;
use Illuminate\Http\UploadedFile;
use Tymon\JWTAuth\Facades\JWTAuth;

class FileUploadSecurityTest extends TestCase
{
    private $user;
    private $userToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = SysAdminModel::factory()->create();
        $this->userToken = JWTAuth::fromUser($this->user);
    }

    /**
     * @test 上传PHP文件伪装成图片
     */
    public function upload_php_file_disguised_as_image()
    {
        // 创建一个伪装成PNG的PHP文件
        $pngHeader = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $phpContent = '<?php system($_GET["cmd"]); ?>';
        $maliciousContent = $pngHeader . $phpContent;

        $file = UploadedFile::fake()->createWithContent('exploit.png.php', $maliciousContent);

        $response = $this->withToken($this->userToken)
            ->postJson('/api/System/attachment/upload', [
                'file' => $file,
            ]);

        // 预期: 应该拒绝上传
        $this->assertNotEquals(200, $response->status(), '不应该接受伪装的PHP文件');
    }

    /**
     * @test 上传SVG文件（可能包含XSS）
     */
    public function upload_svg_with_xss_payload()
    {
        $xssSvg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert("XSS")</script></svg>';

        $file = UploadedFile::fake()->createWithContent('xss.svg', $xssSvg);

        $response = $this->withToken($this->userToken)
            ->postJson('/api/System/attachment/upload', [
                'file' => $file,
            ]);

        // 预期: SVG应该被额外清理或拒绝
        if ($response->status() === 200) {
            $url = $response->json('data.url');
            // 验证SVG被正确转义
            $this->assertStringNotContainsString('<script>', $xssSvg, 'SVG中的脚本应该被清理');
        }
    }

    /**
     * @test 上传超大文件
     */
    public function upload_oversized_file()
    {
        // 创建10MB文件
        $largeContent = str_repeat('A', 10 * 1024 * 1024);
        $file = UploadedFile::fake()->createWithContent('large.jpg', $largeContent);

        $response = $this->withToken($this->userToken)
            ->postJson('/api/System/attachment/upload', [
                'file' => $file,
            ]);

        // 预期: 应该拒绝
        $this->assertNotEquals(200, $response->status(), '不应该接受超大文件');
    }
}
