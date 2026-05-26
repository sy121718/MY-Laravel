<?php
declare(strict_types=1);

namespace Tests\Unit\Dto\CronJob;

use App\Service\CronJob\Dto\CreateCronJobDto;
use App\Service\CronJob\Dto\UpdateCronJobDto;
use Tests\TestCase;

/**
 * CronJob DTO 测试
 */
class CronJobDtoTest extends TestCase
{
    public function test_create_cron_job_dto_from_array(): void
    {
        $data = [
            'job_name' => 'Test Job',
            'cron_expression' => '* * * * *',
            'command' => 'php artisan test',
            'job_category' => 'test',
            'description' => 'Test description',
            'status' => 1,
            'sort_order' => 100,
        ];

        $dto = CreateCronJobDto::fromArray($data);

        $this->assertEquals('Test Job', $dto->jobName);
        $this->assertEquals('* * * * *', $dto->cronExpression);
        $this->assertEquals('php artisan test', $dto->command);
        $this->assertEquals('test', $dto->jobCategory);
        $this->assertEquals('Test description', $dto->description);
        $this->assertEquals(1, $dto->status);
        $this->assertEquals(100, $dto->sortOrder);
    }

    public function test_create_cron_job_dto_with_defaults(): void
    {
        $data = [
            'job_name' => 'Simple Job',
            'cron_expression' => '0 0 * * *',
            'command' => 'php artisan simple',
        ];

        $dto = CreateCronJobDto::fromArray($data);

        $this->assertEquals('Simple Job', $dto->jobName);
        $this->assertEquals('0 0 * * *', $dto->cronExpression);
        $this->assertEquals('php artisan simple', $dto->command);
        $this->assertEquals(1, $dto->status); // 默认值
        $this->assertNull($dto->jobCategory);
        $this->assertNull($dto->description);
        $this->assertNull($dto->sortOrder);
    }

    public function test_update_cron_job_dto_from_array(): void
    {
        $data = [
            'id' => 1,
            'job_name' => 'Updated Job',
            'status' => 0,
        ];

        $dto = UpdateCronJobDto::fromArray($data);

        $this->assertEquals(1, $dto->id);
        $this->assertEquals('Updated Job', $dto->jobName);
        $this->assertEquals(0, $dto->status);
    }

    public function test_update_cron_job_dto_partial_update(): void
    {
        $data = [
            'id' => 1,
            'job_name' => 'Partial Update',
        ];

        $dto = UpdateCronJobDto::fromArray($data);

        $this->assertEquals(1, $dto->id);
        $this->assertEquals('Partial Update', $dto->jobName);
        $this->assertNull($dto->cronExpression);
        $this->assertNull($dto->command);
    }

    public function test_update_cron_job_dto_to_array(): void
    {
        $dto = new UpdateCronJobDto(
            id: 1,
            jobName: 'Array Test',
            cronExpression: '0 */6 * * *',
            status: 1
        );

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals(1, $array['id']);
        $this->assertEquals('Array Test', $array['jobName']);
        $this->assertEquals('0 */6 * * *', $array['cronExpression']);
        $this->assertEquals(1, $array['status']);
    }
}
