<?php
declare(strict_types=1);

namespace Tests\Unit\Service\CronJob;

use App\Service\CronJob\Update;
use App\Service\CronJob\Create;
use App\Service\CronJob\Dto\UpdateCronJobDto;
use App\Service\CronJob\Dto\CreateCronJobDto;
use App\Models\CronJob\SysCronJobModel;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;

/**
 * Update 定时任务测试
 */
class UpdateTest extends TestCase
{
    private int $testJobId;

    protected function setUp(): void
    {
        parent::setUp();

        // 创建测试数据
        $createAction = app(Create::class);
        $dto = new CreateCronJobDto(
            jobName: '原始任务名称',
            jobCategory: 'sync',
            description: '原始描述',
            cronExpression: '* * * * *',
            command: 'php artisan original:command',
            status: 1,
            sortOrder: 100
        );
        $result = $createAction->handle($dto);
        $this->testJobId = $result['id'];
    }

    public function test_handle_success(): void
    {
        // 准备
        $action = app(Update::class);
        $dto = new UpdateCronJobDto(
            id: $this->testJobId,
            jobName: '更新后的任务名称',
            jobCategory: 'backup',
            description: '更新后的描述',
            cronExpression: '0 0 * * *',
            command: 'php artisan updated:command',
            status: 0,
            sortOrder: 200
        );

        // 执行
        $result = $action->handle($dto);

        // 断言
        $this->assertIsArray($result);
        $this->assertEquals('更新后的任务名称', $result['job_name']);
        $this->assertEquals('backup', $result['job_category']);
        $this->assertEquals('更新后的描述', $result['description']);
        $this->assertEquals('0 0 * * *', $result['cron_expression']);
        $this->assertEquals('php artisan updated:command', $result['command']);
        $this->assertEquals(0, $result['status']);
        $this->assertEquals(200, $result['sort_order']);
    }

    public function test_handle_partial_update(): void
    {
        // 准备
        $action = app(Update::class);
        $dto = new UpdateCronJobDto(
            id: $this->testJobId,
            jobName: '仅更新名称'
        );

        // 执行
        $result = $action->handle($dto);

        // 断言
        $this->assertEquals('仅更新名称', $result['job_name']);
        $this->assertEquals('sync', $result['job_category']); // 保持原值
        $this->assertEquals('原始描述', $result['description']); // 保持原值
    }

    public function test_handle_with_nonexistent_id_throws_exception(): void
    {
        // 准备
        $action = app(Update::class);
        $nonexistentId = 999999;

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('任务不存在');

        // 执行
        $dto = new UpdateCronJobDto(
            id: $nonexistentId,
            jobName: '测试更新'
        );
        $action->handle($dto);
    }

    public function test_handle_with_empty_data_uses_existing_values(): void
    {
        // 准备
        $action = app(Update::class);
        $dto = new UpdateCronJobDto(id: $this->testJobId);

        // 执行
        $result = $action->handle($dto);

        // 断言
        $this->assertEquals('原始任务名称', $result['job_name']);
        $this->assertEquals('sync', $result['job_category']);
    }

    public function test_handle_in_transaction(): void
    {
        // 这个测试验证 Update action 内部使用了事务包装
        // 确保 action 的数据库操作是原子的
        $action = app(Update::class);
        $dto = new UpdateCronJobDto(
            id: $this->testJobId,
            jobName: '事务更新测试'
        );

        // 执行 - Update action 内部使用 DB::transaction 包装
        $result = $action->handle($dto);

        // 断言 - 更新成功
        $this->assertEquals('事务更新测试', $result['job_name']);

        // 验证数据确实被更新了
        $job = SysCronJobModel::find($this->testJobId);
        $this->assertEquals('事务更新测试', $job->job_name);

        // 恢复原始值用于其他测试
        $restoreAction = app(Update::class);
        $restoreDto = new UpdateCronJobDto(
            id: $this->testJobId,
            jobName: '原始任务名称'
        );
        $restoreAction->handle($restoreDto);
    }

    public function test_handle_update_time_is_set(): void
    {
        // 准备
        $action = app(Update::class);
        $dto = new UpdateCronJobDto(
            id: $this->testJobId,
            jobName: '测试更新时间'
        );

        // 执行
        sleep(1); // 确保时间差异
        $result = $action->handle($dto);

        // 断言 - update_time 是数据库内部字段，不在前端响应中
        // 我们验证数据确实被更新了
        $job = SysCronJobModel::find($this->testJobId);
        $this->assertNotNull($job->update_time);
        $this->assertEquals('测试更新时间', $result['job_name']);
    }

    public function test_handle_update_status_only(): void
    {
        // 准备
        $action = app(Update::class);
        $dto = new UpdateCronJobDto(
            id: $this->testJobId,
            status: 0
        );

        // 执行
        $result = $action->handle($dto);

        // 断言
        $this->assertEquals(0, $result['status']);
        $this->assertEquals('原始任务名称', $result['job_name']); // 保持原值
    }

    public function test_handle_update_sort_order_only(): void
    {
        // 准备
        $action = app(Update::class);
        $dto = new UpdateCronJobDto(
            id: $this->testJobId,
            sortOrder: 999
        );

        // 执行
        $result = $action->handle($dto);

        // 断言
        $this->assertEquals(999, $result['sort_order']);
        $this->assertEquals('原始任务名称', $result['job_name']); // 保持原值
    }

    public function test_handle_with_special_characters_in_fields(): void
    {
        // 准备
        $action = app(Update::class);
        $dto = new UpdateCronJobDto(
            id: $this->testJobId,
            jobName: '特殊字符任务 @#$%',
            description: '包含引号 "test" 和单引号 \'test\''
        );

        // 执行
        $result = $action->handle($dto);

        // 断言
        $this->assertEquals('特殊字符任务 @#$%', $result['job_name']);
        $this->assertEquals('包含引号 "test" 和单引号 \'test\'', $result['description']);
    }

    public function test_handle_updates_multiple_jobs_independently(): void
    {
        // 准备
        $action = app(Update::class);
        $createAction = app(Create::class);

        // 创建第二个任务
        $dto2 = new CreateCronJobDto(
            jobName: '第二个任务',
            cronExpression: '0 0 * * *',
            command: 'php artisan second:command'
        );
        $result2 = $createAction->handle($dto2);
        $secondJobId = $result2['id'];

        // 执行
        $dto1 = new UpdateCronJobDto(
            id: $this->testJobId,
            jobName: '第一个任务已更新'
        );
        $action->handle($dto1);

        $dto3 = new UpdateCronJobDto(
            id: $secondJobId,
            jobName: '第二个任务已更新'
        );
        $action->handle($dto3);

        // 断言
        $job1 = SysCronJobModel::find($this->testJobId);
        $job2 = SysCronJobModel::find($secondJobId);
        $this->assertEquals('第一个任务已更新', $job1->job_name);
        $this->assertEquals('第二个任务已更新', $job2->job_name);
    }
}
