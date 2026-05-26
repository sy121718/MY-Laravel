<?php
declare(strict_types=1);

namespace Tests\Unit\Service\CronJob;

use App\Service\CronJob\GetList;
use App\Service\CronJob\Create;
use App\Service\CronJob\Dto\CreateCronJobDto;
use App\Models\CronJob\SysCronJobModel;
use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;

/**
 * GetList 定时任务测试
 */
class GetListTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();

        // 清除所有现有记录以隔离测试
        SysCronJobModel::query()->delete();

        // 创建测试数据
        $createAction = app(Create::class);
        $dto1 = new CreateCronJobDto(
            jobName: '测试同步任务',
            jobCategory: 'sync',
            description: '同步数据',
            cronExpression: '* * * * *',
            command: 'php artisan sync:data',
            status: 1,
            sortOrder: 100,
        );
        $createAction->handle($dto1);

        $dto2 = new CreateCronJobDto(
            jobName: '测试备份任务',
            jobCategory: 'backup',
            description: '备份数据库',
            cronExpression: '0 0 * * *',
            command: 'php artisan backup:db',
            status: 1,
            sortOrder: 200,
        );
        $createAction->handle($dto2);

        $dto3 = new CreateCronJobDto(
            jobName: '测试清理任务',
            jobCategory: 'cleanup',
            description: '清理日志',
            cronExpression: '0 */6 * * *',
            command: 'php artisan cleanup:logs',
            status: 0,
            sortOrder: 50,
        );
        $createAction->handle($dto3);
    }

    public function test_handle_returns_paginated_result(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertIsObject($result);
        $this->assertArrayHasKey('data', $result->toArray());
        $this->assertArrayHasKey('current_page', $result->toArray());
        $this->assertArrayHasKey('total', $result->toArray());
    }

    public function test_handle_default_pagination(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertEquals(1, $result->currentPage());
        $this->assertEquals(10, $result->perPage());
    }

    public function test_handle_with_custom_pagination(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'page' => 1,
            'limit' => 2,
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertEquals(1, $result->currentPage());
        $this->assertEquals(2, $result->perPage());
        $this->assertCount(2, $result->items());
    }

    public function test_handle_search_by_job_name(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'search' => '同步',
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertCount(1, $result->items());
        $this->assertEquals('测试同步任务', $result->items()[0]->job_name);
    }

    public function test_handle_search_by_description(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'search' => '日志',
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertCount(1, $result->items());
        $this->assertEquals('测试清理任务', $result->items()[0]->job_name);
    }

    public function test_handle_search_by_command(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'search' => 'backup:db',
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertCount(1, $result->items());
        $this->assertEquals('测试备份任务', $result->items()[0]->job_name);
    }

    public function test_handle_filter_by_job_category(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'job_category' => 'sync',
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertCount(1, $result->items());
        $this->assertEquals('sync', $result->items()[0]->job_category);
    }

    public function test_handle_filter_by_status_active(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'status' => 1,
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertCount(2, $result->items());
        foreach ($result->items() as $item) {
            $this->assertEquals(1, $item->status);
        }
    }

    public function test_handle_filter_by_status_inactive(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'status' => 0,
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertCount(1, $result->items());
        $this->assertEquals(0, $result->items()[0]->status);
    }

    public function test_handle_default_sort_order(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [];

        // 执行
        $result = $action->handle($data);

        // 断言
        $items = $result->items();
        // 升序排序时，items[0] 应该具有最小值 (50 <= 100 <= 200)
        $this->assertLessThanOrEqual($items[1]->sort_order, $items[0]->sort_order);
    }

    public function test_handle_custom_sort_field(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'sort_field' => 'id',
            'sort_direction' => 'desc',
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $items = $result->items();
        $this->assertGreaterThan($items[1]->id, $items[0]->id);
    }

    public function test_handle_with_empty_search(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'search' => '',
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertGreaterThanOrEqual(3, $result->total());
    }

    public function test_handle_with_nonexistent_search(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'search' => '不存在的任务名称xyz123',
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertCount(0, $result->items());
    }

    public function test_handle_combined_filters(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'job_category' => 'backup',
            'status' => 1,
            'search' => '备份',
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertCount(1, $result->items());
        $this->assertEquals('测试备份任务', $result->items()[0]->job_name);
    }

    public function test_handle_returns_correct_total(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertGreaterThanOrEqual(3, $result->total());
    }

    public function test_handle_with_page_beyond_range(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'page' => 999,
            'limit' => 10,
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertCount(0, $result->items());
        $this->assertEquals(999, $result->currentPage());
    }

    public function test_handle_with_zero_limit(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'limit' => 0,
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertCount(0, $result->items());
    }
}
