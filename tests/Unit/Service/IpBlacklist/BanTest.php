<?php
declare(strict_types=1);

namespace Tests\Unit\Service\IpBlacklist;

use Tests\TestCase;
use App\Service\IpBlacklist\Ban;
use App\Service\IpBlacklist\Dto\CreateBanDto;
use App\Models\IpBlacklist\IpBlacklistModel;

class BanTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // 清理测试数据
        IpBlacklistModel::query()->delete();
    }

    public function test_handle_create_new_ban(): void
    {
        $action = app(Ban::class);
        $ipAddress = '192.168.1.' . rand(100, 250);
        $dto = new CreateBanDto(
            ipAddress: $ipAddress,
            errorType: 'attack',
            banReason: 'SQL注入尝试',
            banDuration: 30,
        );

        $result = $action->handle($dto);

        $this->assertIsArray($result);
        $this->assertEquals($ipAddress, $result['ip_address']);
        $this->assertEquals('attack', $result['error_type']);
        $this->assertEquals(1, $result['ban_count']);
        $this->assertDatabaseHas('ip_blacklist', [
            'ip_address' => $ipAddress,
        ]);
    }

    public function test_handle_extend_existing_ban(): void
    {
        $action = app(Ban::class);
        $ipAddress = '192.168.1.' . rand(100, 250);

        // 第一次拉黑
        $dto1 = new CreateBanDto(
            ipAddress: $ipAddress,
            errorType: 'test',
            banReason: '测试拉黑',
            banDuration: 10,
        );
        $result1 = $action->handle($dto1);

        // 第二次拉黑，延长有效期
        $dto2 = new CreateBanDto(
            ipAddress: $ipAddress,
            errorType: 'test',
            banReason: '再次拉黑',
            banDuration: 20,
        );
        $result2 = $action->handle($dto2);

        $this->assertEquals(2, $result2['ban_count']);
        $this->assertEquals($result1['id'], $result2['id']);
    }

    public function test_handle_with_custom_duration(): void
    {
        $action = app(Ban::class);
        $ipAddress = '192.168.1.' . rand(100, 250);
        $dto = new CreateBanDto(
            ipAddress: $ipAddress,
            errorType: 'spam',
            banDuration: 60,
        );

        $result = $action->handle($dto);

        $this->assertArrayHasKey('banned_at', $result);
        $this->assertArrayHasKey('banned_until', $result);
    }

    public function test_handle_with_operator_id(): void
    {
        $action = app(Ban::class);
        $ipAddress = '192.168.1.' . rand(100, 250);
        $dto = new CreateBanDto(
            ipAddress: $ipAddress,
            errorType: 'manual',
            operatorId: 1,
            banDuration: 30,
        );

        $result = $action->handle($dto);

        $this->assertArrayHasKey('operator_id', $result);
    }

    public function test_handle_with_default_duration(): void
    {
        $action = app(Ban::class);
        $ipAddress = '192.168.1.' . rand(100, 250);
        $dto = new CreateBanDto(
            ipAddress: $ipAddress,
            errorType: 'other',
        );

        $result = $action->handle($dto);

        $this->assertIsArray($result);
        $this->assertEquals(30, $dto->banDuration);
    }

    public function test_handle_with_remark(): void
    {
        $action = app(Ban::class);
        $ipAddress = '192.168.1.' . rand(100, 250);
        $dto = new CreateBanDto(
            ipAddress: $ipAddress,
            errorType: 'other',
            remark: '需要监控的IP',
        );

        $result = $action->handle($dto);

        $this->assertEquals('需要监控的IP', $result['remark']);
    }

    public function test_handle_multiple_ips(): void
    {
        $action = app(Ban::class);

        $ip1 = '10.0.0.' . rand(1, 250);
        $ip2 = '10.0.0.' . rand(1, 250);

        $action->handle(new CreateBanDto(
            ipAddress: $ip1,
            errorType: 'scan',
        ));

        $action->handle(new CreateBanDto(
            ipAddress: $ip2,
            errorType: 'scan',
        ));

        $this->assertDatabaseHas('ip_blacklist', ['ip_address' => $ip1]);
        $this->assertDatabaseHas('ip_blacklist', ['ip_address' => $ip2]);
    }
}
