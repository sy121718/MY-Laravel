<?php

declare(strict_types=1);

namespace Database\Factories\Log;

use App\Models\Log\SysOperationLogsModel;
use App\Models\Admin\SysAdminModel;
use Illuminate\Database\Eloquent\Factories\Factory;

class SysOperationLogsModelFactory extends Factory
{
    protected $model = SysOperationLogsModel::class;

    public function definition(): array
    {
        return [
            'admin_id' => SysAdminModel::factory(),
            'menu_id' => null,
            'perm_dict_id' => null,
            'service_method' => fake()->word() . '@' . fake()->word(),
            'operation' => fake()->sentence(3),
            'api_path' => '/' . fake()->word() . '/' . fake()->word(),
            'http_method' => fake()->randomElement(['GET', 'POST', 'PUT', 'DELETE']),
            'request_data' => json_encode([]),
            'response_data' => json_encode(['success' => true]),
            'ip' => fake()->ipv4(),
            'location' => fake()->city() . ', ' . fake()->country(),
            'user_agent' => fake()->userAgent(),
            'result' => fake()->randomElement([0, 1]),
            'content' => fake()->optional()->sentence(),
            'execution_time' => fake()->numberBetween(10, 1000),
            'create_by' => 1,
            'create_time' => \millisecond(),
        ];
    }
}
