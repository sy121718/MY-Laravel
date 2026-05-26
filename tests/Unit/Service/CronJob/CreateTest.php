<?php
declare(strict_types=1);

namespace Tests\Unit\Service\CronJob;

use App\Service\CronJob\Create;
use App\Service\CronJob\Dto\CreateCronJobDto;
use App\Models\CronJob\SysCronJobModel;
use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;

/**
 * Create 定时任务测试
 */
class CreateTest extends TestCase
{

    public function test_handle_success(): void
    {
        $action = app(Create::class);
        $dto = new CreateCronJobDto(
            jobName: '测试定时任务',
            jobCategory: 'sync',
            description: '这是一个测试任务',
            cronExpression: '* * * * *',
            command: 'php artisan test:command',
            status: 1,
            sortOrder: 100,
        );

        $result = $action->handle($dto);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('id', $result);
        $this->assertGreaterThan(0, $result['id']);
        $this->assertDatabaseHas('sys_cron_job', [
            'job_name' => '测试定时任务',
            'job_category' => 'sync',
            'cron_expression' => '* * * * *',
            'command' => 'php artisan test:command',
        ]);
    }

    public function test_handle_with_minimal_data(): void
    {
        $action = app(Create::class);
        $dto = new CreateCronJobDto(
            jobName: '最小数据任务',
            cronExpression: '0 0 * * *',
            command: 'php artisan minimal:command',
        );

        $result = $action->handle($dto);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('id', $result);

        $job = SysCronJobModel::find($result['id']);
        $this->assertEquals(1, $job->status);
        $this->assertEquals(0, $job->sort_order);
        $this->assertEquals('default', $job->job_category);
    }

    public function test_handle_with_empty_job_name_throws_exception(): void
    {
        $action = app(Create::class);
        $dto = new CreateCronJobDto(
            jobName: '',
            cronExpression: '* * * * *',
            command: 'php artisan test:command',
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('任务名称不能为空');

        $action->handle($dto);
    }

    public function test_handle_with_empty_cron_expression_throws_exception(): void
    {
        $action = app(Create::class);
        $dto = new CreateCronJobDto(
            jobName: '测试任务',
            cronExpression: '',
            command: 'php artisan test:command',
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Cron表达式不能为空');

        $action->handle($dto);
    }

    public function test_handle_with_empty_command_throws_exception(): void
    {
        $action = app(Create::class);
        $dto = new CreateCronJobDto(
            jobName: '测试任务',
            cronExpression: '* * * * *',
            command: '',
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('执行命令不能为空');

        $action->handle($dto);
    }

    public function test_handle_in_transaction(): void
    {
        $action = app(Create::class);
        $dto = new CreateCronJobDto(
            jobName: '事务测试任务',
            cronExpression: '*/5 * * * *',
            command: 'php artisan transaction:test',
        );

        $result = $action->handle($dto);

        $this->assertArrayHasKey('id', $result);
        $this->assertGreaterThan(0, $result['id']);
        $this->assertEquals('事务测试任务', $result['job_name']);
        $this->assertDatabaseHas('sys_cron_job', ['job_name' => '事务测试任务']);

        SysCronJobModel::destroy($result['id']);
    }

    public function test_handle_with_special_characters_in_command(): void
    {
        $action = app(Create::class);
        $dto = new CreateCronJobDto(
            jobName: '特殊字符命令任务',
            cronExpression: '0 0 * * *',
            command: 'php artisan test:command --option=value --arg="test with spaces"',
        );

        $result = $action->handle($dto);

        $this->assertArrayHasKey('id', $result);
        $this->assertDatabaseHas('sys_cron_job', [
            'command' => 'php artisan test:command --option=value --arg="test with spaces"',
        ]);
    }

    public function test_handle_with_zero_status(): void
    {
        $action = app(Create::class);
        $dto = new CreateCronJobDto(
            jobName: '禁用状态任务',
            cronExpression: '0 0 * * *',
            command: 'php artisan disabled:task',
            status: 0,
        );

        $result = $action->handle($dto);

        $this->assertArrayHasKey('id', $result);
        $job = SysCronJobModel::find($result['id']);
        $this->assertEquals(0, $job->status);
    }

    public function test_handle_with_negative_sort_order(): void
    {
        $action = app(Create::class);
        $dto = new CreateCronJobDto(
            jobName: '负数排序任务',
            cronExpression: '0 0 * * *',
            command: 'php artisan negative:sort',
            sortOrder: -10,
        );

        $result = $action->handle($dto);

        $this->assertArrayHasKey('id', $result);
        $job = SysCronJobModel::find($result['id']);
        $this->assertEquals(-10, $job->sort_order);
    }
}
