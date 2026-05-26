<?php
declare(strict_types=1);

namespace Tests\Unit\Service\IpBlacklist;

use Tests\TestCase;
use App\Service\IpBlacklist\Ban;
use App\Service\IpBlacklist\CheckIp;
use App\Service\IpBlacklist\Dto\CreateBanDto;
use App\Models\IpBlacklist\IpBlacklistModel;

class CheckIpTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // 清理测试数据
        IpBlacklistModel::query()->delete();
    }

    public function test_handle_returns_null_for_non_banned_ip(): void
    {
        $action = app(CheckIp::class);
        $ip = '192.168.1.' . rand(100, 250);
        $result = $action->handle($ip);

        $this->assertNull($result);
    }

    public function test_handle_returns_ban_info_for_banned_ip(): void
    {
        // 先拉黑IP
        $banAction = app(Ban::class);
        $ip = '192.168.1.' . rand(100, 250);
        $banAction->handle(new CreateBanDto(
            ipAddress: $ip,
            errorType: 'attack',
            banReason: '恶意攻击',
        ));

        $checkAction = app(CheckIp::class);
        $result = $checkAction->handle($ip);

        $this->assertIsArray($result);
        $this->assertEquals($ip, $result['ip_address']);
        $this->assertEquals('attack', $result['error_type']);
    }

    public function test_static_isBanned(): void
    {
        $banAction = app(Ban::class);
        $ip1 = '192.168.1.' . rand(100, 250);
        $ip2 = '192.168.1.' . rand(100, 250);

        $banAction->handle(new CreateBanDto(
            ipAddress: $ip1,
            errorType: 'test',
        ));

        $this->assertTrue(CheckIp::isBanned($ip1));
        $this->assertFalse(CheckIp::isBanned($ip2));
    }

    public function test_static_getBanInfo(): void
    {
        $banAction = app(Ban::class);
        $ip = '192.168.1.' . rand(100, 250);
        $banAction->handle(new CreateBanDto(
            ipAddress: $ip,
            errorType: 'spam',
        ));

        $banInfo = CheckIp::getBanInfo($ip);

        $this->assertIsArray($banInfo);
        $this->assertEquals($ip, $banInfo['ip_address']);
        $this->assertEquals('spam', $banInfo['error_type']);
    }

    public function test_static_getBanInfo_returns_null_for_non_banned(): void
    {
        $ip = '192.168.1.' . rand(100, 250);
        $banInfo = CheckIp::getBanInfo($ip);

        $this->assertNull($banInfo);
    }

    public function test_static_banIp(): void
    {
        $result = CheckIp::banIp(
            '192.168.1.' . rand(100, 250),
            'manual',
            '手动拉黑',
            60,
        );

        $this->assertIsArray($result);
        $this->assertTrue(CheckIp::isBanned($result['ip_address']));
    }

    public function test_static_unbanIp(): void
    {
        $ip = '192.168.1.' . rand(100, 250);
        // 先拉黑
        CheckIp::banIp($ip, 'test');

        $count = CheckIp::unbanIp($ip);

        $this->assertGreaterThanOrEqual(1, $count);
        $this->assertFalse(CheckIp::isBanned($ip));
    }

    public function test_handle_checks_expiration(): void
    {
        // 拉黑一个短时间的IP（已过期）
        $banAction = app(Ban::class);
        $ip = '192.168.1.' . rand(100, 250);
        $banAction->handle(new CreateBanDto(
            ipAddress: $ip,
            errorType: 'test',
            banDuration: 1, // 1分钟
        ));

        // 等待过期
        sleep(65);

        $checkAction = app(CheckIp::class);
        $result = $checkAction->handle($ip);

        // 过期的记录应该返回 null
        $this->assertNull($result);
    }

    public function test_multiple_bans_for_same_ip(): void
    {
        $banAction = app(Ban::class);
        $ip = '192.168.1.' . rand(100, 250);

        // 多次拉黑同一IP
        $banAction->handle(new CreateBanDto(
            ipAddress: $ip,
            errorType: 'first',
            banDuration: 10,
        ));

        $banAction->handle(new CreateBanDto(
            ipAddress: $ip,
            errorType: 'second',
            banDuration: 20,
        ));

        $checkAction = app(CheckIp::class);
        $result = $checkAction->handle($ip);

        $this->assertIsArray($result);
        $this->assertGreaterThanOrEqual(2, $result['ban_count']);
    }
}
