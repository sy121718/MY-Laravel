<?php
declare(strict_types=1);

namespace Tests\Unit\Service\CronJob;

use App\Service\CronJob\Delete;
use App\Service\CronJob\Create;
use App\Service\CronJob\Dto\CreateCronJobDto;
use App\Models\CronJob\SysCronJobModel;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;

/**
 * Delete 定时任务测试
 */
class DeleteTest extends TestCase
{
    private int $testJobId;

    protected function setUp(): void
    {
        parent::setUp();

        // 创建测试数据
        $createAction = app(Create::class);
        $dto = new CreateCronJobDto(
            jobName: '待删除任务',
            jobCategory: 'test',
            description: '用于删除测试',
            cronExpression: '* * * * *',
            command: 'php artisan test:delete',
            status: 1,
        );
        $result = $createAction->handle($dto);
        $this->testJobId = $result['id'];
    }

    public function test_handle_success(): void
    {
        // 准备
        $action = app(Delete::class);

        // 断言 - 验证任务存在
        $this->assertDatabaseHas('sys_cron_job', [
            'id' => $this->testJobId,
        ]);

        // 执行
        $result = $action->handle($this->testJobId);

        // 断言
        $this->assertTrue($result);
        $this->assertDatabaseMissing('sys_cron_job', [
            'id' => $this->testJobId,
        ]);
    }

    public function test_handle_with_nonexistent_id_throws_exception(): void
    {
        // 准备
        $action = app(Delete::class);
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
        $action = app(Delete::class);

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('任务不存在');

        // 执行
        $action->handle(0);
    }

    public function test_handle_with_negative_id_throws_exception(): void
    {
        // 准备
        $action = app(Delete::class);

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('任务不存在');

        // 执行
        $action->handle(-1);
    }

    public function test_handle_in_transaction(): void
    {
        // 准备
        $action = app(Delete::class);
        $createAction = app(Create::class);

        // 为此测试创建新任务
        $dto = new CreateCronJobDto(
            jobName: '事务删除测试任务',
            cronExpression: '0 0 * * *',
            command: 'php artisan transaction:delete:test',
        );
        $job = $createAction->handle($dto);

        // 执行 - Delete action 内部使用 DB::transaction 包装
        $action->handle($job['id']);

        // 断言 - 删除成功
        $this->assertDatabaseMissing('sys_cron_job', [
            'id' => $job['id'],
        ]);

        // 为其他测试重新创建 testJobId
        $newDto = new CreateCronJobDto(
            jobName: '待删除任务',
            jobCategory: 'test',
            description: '用于删除测试',
            cronExpression: '* * * * *',
            command: 'php artisan test:delete',
            status: 1,
        );
        $newJob = $createAction->handle($newDto);
        $this->testJobId = $newJob['id'];
    }

    public function test_handle_can_delete_multiple_jobs(): void
    {
        // 准备
        $action = app(Delete::class);
        $createAction = app(Create::class);

        // 创建多个任务
        $dto1 = new CreateCronJobDto(
            jobName: '任务1',
            cronExpression: '0 0 * * *',
            command: 'php artisan job1',
        );
        $job1 = $createAction->handle($dto1);

        $dto2 = new CreateCronJobDto(
            jobName: '任务2',
            cronExpression: '0 0 * * *',
            command: 'php artisan job2',
        );
        $job2 = $createAction->handle($dto2);

        $dto3 = new CreateCronJobDto(
            jobName: '任务3',
            cronExpression: '0 0 * * *',
            command: 'php artisan job3',
        );
        $job3 = $createAction->handle($dto3);

        // 执行
        $action->handle($job1['id']);
        $action->handle($job2['id']);
        $action->handle($job3['id']);

        // 断言
        $this->assertDatabaseMissing('sys_cron_job', ['id' => $job1['id']]);
        $this->assertDatabaseMissing('sys_cron_job', ['id' => $job2['id']]);
        $this->assertDatabaseMissing('sys_cron_job', ['id' => $job3['id']]);
    }

    public function test_handle_deleting_inactive_job(): void
    {
        // 准备
        $action = app(Delete::class);
        $createAction = app(Create::class);

        $dto = new CreateCronJobDto(
            jobName: '禁用的任务',
            cronExpression: '0 0 * * *',
            command: 'php artisan disabled:job',
            status: 0,
        );
        $result = $createAction->handle($dto);

        // 执行
        $deleteResult = $action->handle($result['id']);

        // 断言
        $this->assertTrue($deleteResult);
        $this->assertDatabaseMissing('sys_cron_job', [
            'id' => $result['id'],
            'job_name' => '禁用的任务',
        ]);
    }

    public function test_handle_deleting_job_with_special_characters(): void
    {
        // 准备
        $action = app(Delete::class);
        $createAction = app(Create::class);

        $dto = new CreateCronJobDto(
            jobName: '特殊字符任务 @#$%',
            description: '包含 "引号" 和 \'单引号\'',
            cronExpression: '0 0 * * *',
            command: 'php artisan special:chars --option="value"',
        );
        $result = $createAction->handle($dto);

        // 执行
        $deleteResult = $action->handle($result['id']);

        // 断言
        $this->assertTrue($deleteResult);
        $this->assertDatabaseMissing('sys_cron_job', [
            'id' => $result['id'],
        ]);
    }

    public function test_handle_idempotent(): void
    {
        // 准备
        $action = app(Delete::class);

        // 执行 - 第一次删除
        $action->handle($this->testJobId);

        // 断言 - 验证已删除
        $this->assertDatabaseMissing('sys_cron_job', [
            'id' => $this->testJobId,
        ]);

        // 尝试再次删除应该抛出异常
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('任务不存在');
        $action->handle($this->testJobId);
    }

    public function test_handle_returns_bool(): void
    {
        // 准备
        $action = app(Delete::class);

        // 执行
        $result = $action->handle($this->testJobId);

        // 断言
        $this->assertIsBool($result);
        $this->assertTrue($result);
    }
}
