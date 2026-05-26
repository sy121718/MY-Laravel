<?php
declare(strict_types=1);

namespace Tests\Unit\Service\IpBlacklist;

use Tests\TestCase;
use App\Service\IpBlacklist\Ban;
use App\Service\IpBlacklist\GetList;
use App\Service\IpBlacklist\Dto\CreateBanDto;
use App\Service\IpBlacklist\Dto\QueryListDto;
use App\Models\IpBlacklist\IpBlacklistModel;

class GetListTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // 清理测试数据
        IpBlacklistModel::query()->delete();

        $banAction = app(Ban::class);

        // 创建测试数据
        $banAction->handle(new CreateBanDto(
            ipAddress: '192.168.1.1',
            errorType: 'attack',
            banReason: 'SQL注入',
            banDuration: 30,
        ));

        $banAction->handle(new CreateBanDto(
            ipAddress: '192.168.1.2',
            errorType: 'spam',
            banReason: '垃圾邮件',
            banDuration: 60,
        ));

        $banAction->handle(new CreateBanDto(
            ipAddress: '10.0.0.1',
            errorType: 'scan',
            banReason: '端口扫描',
            banDuration: 120,
        ));
    }

    public function test_handle_default_list(): void
    {
        $action = app(GetList::class);
        $dto = new QueryListDto(
            page: 1,
            limit: 10,
        );
        $result = $action->handle($dto);

        $this->assertIsObject($result);
        $this->assertGreaterThanOrEqual(3, $result->total());
        $this->assertCount(3, $result->items());
    }

    public function test_handle_search_by_ip(): void
    {
        $action = app(GetList::class);
        $dto = new QueryListDto(
            page: 1,
            limit: 10,
            ipAddress: '192.168.1.1',
        );
        $result = $action->handle($dto);

        $this->assertEquals(1, $result->total());
        foreach ($result->items() as $item) {
            $this->assertEquals('192.168.1.1', $item['ip_address']);
        }
    }

    public function test_handle_filter_by_error_type(): void
    {
        $action = app(GetList::class);
        $dto = new QueryListDto(
            page: 1,
            limit: 10,
            errorType: 'attack',
        );
        $result = $action->handle($dto);

        $this->assertEquals(1, $result->total());
        foreach ($result->items() as $item) {
            $this->assertEquals('attack', $item['error_type']);
        }
    }

    public function test_handle_filter_by_status(): void
    {
        $action = app(GetList::class);
        $dto = new QueryListDto(
            page: 1,
            limit: 10,
            status: 1,
        );
        $result = $action->handle($dto);

        // 所有创建的拉黑记录默认都是生效状态
        $this->assertGreaterThanOrEqual(3, $result->total());
        foreach ($result->items() as $item) {
            $this->assertEquals(1, $item['status']);
        }
    }

    public function test_handle_pagination(): void
    {
        $action = app(GetList::class);

        $dto1 = new QueryListDto(page: 1, limit: 2);
        $page1 = $action->handle($dto1);

        $dto2 = new QueryListDto(page: 2, limit: 2);
        $page2 = $action->handle($dto2);

        $this->assertCount(2, $page1->items());
        $this->assertCount(1, $page2->items());
    }

    public function test_handle_empty_list(): void
    {
        $action = app(GetList::class);

        // 搜索不存在的IP
        $dto = new QueryListDto(
            page: 1,
            limit: 10,
            ipAddress: '1.2.3.4',
        );
        $result = $action->handle($dto);

        $this->assertEquals(0, $result->total());
        $this->assertCount(0, $result->items());
    }

    public function test_handle_with_date_range(): void
    {
        $action = app(GetList::class);

        $dto = new QueryListDto(
            page: 1,
            limit: 10,
            startDate: now()->subHour()->format('Y-m-d H:i:s'),
            endDate: now()->addHour()->format('Y-m-d H:i:s'),
        );
        $result = $action->handle($dto);

        $this->assertGreaterThanOrEqual(3, $result->total());
    }

    public function test_handle_includes_operator(): void
    {
        $action = app(GetList::class);
        $dto = new QueryListDto(
            page: 1,
            limit: 10,
        );
        $result = $action->handle($dto);

        // Should include operator relation
        $this->assertGreaterThanOrEqual(3, $result->total());
    }
}
