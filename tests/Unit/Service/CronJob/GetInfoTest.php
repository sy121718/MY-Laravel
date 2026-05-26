<?php
declare(strict_types=1);

namespace Tests\Unit\Service\CronJob;

use App\Service\CronJob\GetInfo;
use App\Service\CronJob\Create;
use App\Service\CronJob\Dto\CreateCronJobDto;
use App\Models\CronJob\SysCronJobModel;
use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;

/**
 * GetInfo 定时任务测试
 */
class GetInfoTest extends TestCase
{
    private int $testJobId;

    protected function setUp(): void
    {
        parent::setUp();

        // 创建测试数据
        $createAction = app(Create::class);
        $dto = new CreateCronJobDto(
            jobName: '详情测试任务',
            jobCategory: 'test',
            description: '这是一个用于详情测试的任务',
            cronExpression: '*/5 * * * *',
            command: 'php artisan test:info',
            status: 1,
            sortOrder: 150,
        );
        $result = $createAction->handle($dto);
        $this->testJobId = $result['id'];
    }

    public function test_handle_success(): void
    {
        // 准备
        $action = app(GetInfo::class);

        // 执行
        $result = $action->handle($this->testJobId);

        // 断言
        $this->assertIsArray($result);
        $this->assertEquals($this->testJobId, $result['id']);
        $this->assertEquals('详情测试任务', $result['job_name']);
        $this->assertEquals('test', $result['job_category']);
        $this->assertEquals('这是一个用于详情测试的任务', $result['description']);
        $this->assertEquals('*/5 * * * *', $result['cron_expression']);
        $this->assertEquals('php artisan test:info', $result['command']);
        $this->assertEquals(1, $result['status']);
        $this->assertEquals(150, $result['sort_order']);
    }

    public function test_handle_with_nonexistent_id_throws_exception(): void
    {
        // 准备
        $action = app(GetInfo::class);
        $nonexistentId = 999999;

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('任务不存在');

        // 执行
        $action->handle($nonexistentId);
    }

    public function test_handle_with_zero_id_throws_exception(): void
    {
        // 准备
        $action = app(GetInfo::class);

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('任务不存在');

        // 执行
        $action->handle(0);
    }

    public function test_handle_with_negative_id_throws_exception(): void
    {
        // 准备
        $action = app(GetInfo::class);

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('任务不存在');

        // 执行
        $action->handle(-1);
    }

    public function test_handle_returns_all_fields(): void
    {
        // 准备
        $action = app(GetInfo::class);

        // 执行
        $result = $action->handle($this->testJobId);

        // 断言
        $expectedFields = [
            'id', 'job_name', 'job_category', 'description',
            'cron_expression', 'command', 'status', 'sort_order',
            'last_sync_time', 'create_time', 'update_time'
        ];

        foreach ($expectedFields as $field) {
            $this->assertArrayHasKey($field, $result);
        }
    }

    public function test_handle_with_inactive_job(): void
    {
        // 准备
        $action = app(GetInfo::class);
        $createAction = app(Create::class);

        $dto = new CreateCronJobDto(
            jobName: '禁用任务',
            cronExpression: '0 0 * * *',
            command: 'php artisan disabled:job',
            status: 0,
        );
        $result = $createAction->handle($dto);

        // 执行
        $jobInfo = $action->handle($result['id']);

        // 断言
        $this->assertEquals(0, $jobInfo['status']);
        $this->assertEquals('禁用任务', $jobInfo['job_name']);
    }

    public function test_handle_with_special_characters(): void
    {
        // 准备
        $action = app(GetInfo::class);
        $createAction = app(Create::class);

        $dto = new CreateCronJobDto(
            jobName: '特殊字符任务 @#$%',
            description: '包含 "双引号" 和 \'单引号\'',
            cronExpression: '0 0 * * *',
            command: 'php artisan test --option="value with spaces"',
        );
        $result = $createAction->handle($dto);

        // 执行
        $jobInfo = $action->handle($result['id']);

        // 断言
        $this->assertEquals('特殊字符任务 @#$%', $jobInfo['job_name']);
        $this->assertEquals('包含 "双引号" 和 \'单引号\'', $jobInfo['description']);
        $this->assertEquals('php artisan test --option="value with spaces"', $jobInfo['command']);
    }

    public function test_handle_returns_null_fields(): void
    {
        // 准备
        $action = app(GetInfo::class);
        $createAction = app(Create::class);

        $dto = new CreateCronJobDto(
            jobName: '最小字段任务',
            cronExpression: '0 0 * * *',
            command: 'php artisan minimal:job',
        );
        $result = $createAction->handle($dto);

        // 执行
        $jobInfo = $action->handle($result['id']);

        // 断言
        $this->assertEquals('default', $jobInfo['job_category']);
        $this->assertNull($jobInfo['description']);
    }

    public function test_handle_returns_timestamps(): void
    {
        // 准备
        $action = app(GetInfo::class);

        // 执行
        $result = $action->handle($this->testJobId);

        // 断言
        $this->assertArrayHasKey('create_time', $result);
        $this->assertArrayHasKey('update_time', $result);
        $this->assertNotNull($result['create_time']);
    }

    public function test_handle_gets_correct_job_by_id(): void
    {
        // 准备
        $action = app(GetInfo::class);
        $createAction = app(Create::class);

        // 创建多个任务
        $dto1 = new CreateCronJobDto(
            jobName: '第一个任务',
            cronExpression: '0 0 * * *',
            command: 'php artisan first:job',
        );
        $result1 = $createAction->handle($dto1);

        $dto2 = new CreateCronJobDto(
            jobName: '第二个任务',
            cronExpression: '0 0 * * *',
            command: 'php artisan second:job',
        );
        $result2 = $createAction->handle($dto2);

        // 执行
        $job1 = $action->handle($result1['id']);
        $job2 = $action->handle($result2['id']);

        // 断言
        $this->assertEquals('第一个任务', $job1['job_name']);
        $this->assertEquals('第二个任务', $job2['job_name']);
        $this->assertNotEquals($job1['id'], $job2['id']);
    }

    public function test_handle_idempotent(): void
    {
        // 准备
        $action = app(GetInfo::class);

        // 执行
        $result1 = $action->handle($this->testJobId);
        $result2 = $action->handle($this->testJobId);

        // 断言
        $this->assertEquals($result1, $result2);
    }

    public function test_handle_with_minimal_sort_order(): void
    {
        // 准备
        $action = app(GetInfo::class);
        $createAction = app(Create::class);

        $dto = new CreateCronJobDto(
            jobName: '最小排序任务',
            cronExpression: '0 0 * * *',
            command: 'php artisan min:sort',
            sortOrder: -999,
        );
        $result = $createAction->handle($dto);

        // 执行
        $jobInfo = $action->handle($result['id']);

        // 断言
        $this->assertEquals(-999, $jobInfo['sort_order']);
    }

    public function test_handle_with_max_sort_order(): void
    {
        // 准备
        $action = app(GetInfo::class);
        $createAction = app(Create::class);

        $dto = new CreateCronJobDto(
            jobName: '最大排序任务',
            cronExpression: '0 0 * * *',
            command: 'php artisan max:sort',
            sortOrder: 999999,
        );
        $result = $createAction->handle($dto);

        // 执行
        $jobInfo = $action->handle($result['id']);

        // 断言
        $this->assertEquals(999999, $jobInfo['sort_order']);
    }
}
