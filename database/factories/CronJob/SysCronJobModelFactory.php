<?php

declare(strict_types=1);

namespace Database\Factories\CronJob;

use App\Models\CronJob\SysCronJobModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<SysCronJobModel>
 */
class SysCronJobModelFactory extends Factory
{
    protected $model = SysCronJobModel::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'job_name' => fake()->word() . '_job',
            'job_category' => fake()->randomElement(['sync', 'cleanup', 'report', 'backup']),
            'description' => fake()->sentence(),
            'cron_expression' => fake()->randomElement([
                '* * * * *',
                '0 * * * *',
                '0 0 * * *',
                '0 0 * * 0',
            ]),
            'command' => 'php artisan schedule:run',
            'status' => fake()->boolean(70) ? 1 : 0,
            'sort_order' => fake()->numberBetween(1, 100),
            'last_sync_time' => fake()->dateTimeBetween('-1 week', 'now')->format('Y-m-d H:i:s'),
            'create_by' => 1,
            'create_time' => \millisecond(),
            'update_by' => null,
            'update_time' => null,
        ];
    }

    /**
     * 启用状态
     */
    public function enabled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 1,
        ]);
    }

    /**
     * 禁用状态
     */
    public function disabled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 0,
        ]);
    }
}
