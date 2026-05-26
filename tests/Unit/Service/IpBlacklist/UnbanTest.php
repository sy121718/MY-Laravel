<?php
declare(strict_types=1);

namespace Tests\Unit\Service\IpBlacklist;

use Tests\TestCase;
use App\Service\IpBlacklist\Ban;
use App\Service\IpBlacklist\Unban;
use App\Service\IpBlacklist\Dto\CreateBanDto;
use App\Service\IpBlacklist\Dto\UpdateBanDto;
use App\Models\IpBlacklist\IpBlacklistModel;

class UnbanTest extends TestCase
{
    public function test_handle_success(): void
    {
        // 先创建拉黑记录
        $banAction = app(Ban::class);
        $banDto = new CreateBanDto(
            ipAddress: '192.168.1.200',
            errorType: 'test',
            banDuration: 30,
        );
        $banResult = $banAction->handle($banDto);

        // 解除拉黑
        $unbanAction = app(Unban::class);
        $dto = new UpdateBanDto(
            id: $banResult['id'],
            remark: '误拉黑，解除',
        );

        $result = $unbanAction->handle($dto);

        $this->assertIsArray($result);
        $this->assertEquals(2, $result['status']); // STATUS_MANUAL_LIFTED
        $this->assertEquals('误拉黑，解除', $result['remark']);
    }

    public function test_handle_with_nonexistent_id_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('拉黑记录不存在');

        $action = app(Unban::class);
        $dto = new UpdateBanDto(
            id: 999999,
        );
        $action->handle($dto);
    }

    public function test_handle_with_inactive_record_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('已失效或已被解除');

        $banAction = app(Ban::class);
        $banResult = $banAction->handle(new CreateBanDto(
            ipAddress: '192.168.1.201',
            errorType: 'test',
        ));

        // 先解除一次
        $unbanAction = app(Unban::class);
        $unbanAction->handle(new UpdateBanDto(
            id: $banResult['id'],
        ));

        // 再次解除应该失败
        $this->expectException(\InvalidArgumentException::class);
        $unbanAction->handle(new UpdateBanDto(
            id: $banResult['id'],
        ));
    }

    public function test_handle_unbanByIp(): void
    {
        // 拉黑同一IP多次
        $banAction = app(Ban::class);
        $banAction->handle(new CreateBanDto(
            ipAddress: '192.168.1.202',
            errorType: 'test',
        ));

        $banAction->handle(new CreateBanDto(
            ipAddress: '192.168.1.202',
            errorType: 'test',
        ));

        $unbanAction = app(Unban::class);
        $count = $unbanAction->unbanByIp('192.168.1.202');

        $this->assertGreaterThanOrEqual(1, $count);
    }
}
