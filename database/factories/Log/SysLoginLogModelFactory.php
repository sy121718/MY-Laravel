<?php

declare(strict_types=1);

namespace Database\Factories\Log;

use App\Models\Log\SysLoginLogModel;
use App\Models\Admin\SysAdminModel;
use Illuminate\Database\Eloquent\Factories\Factory;

class SysLoginLogModelFactory extends Factory
{
    protected $model = SysLoginLogModel::class;

    public function definition(): array
    {
        return [
            'user_id' => SysAdminModel::factory(),
            'username' => fake()->userName(),
            'ip_address' => fake()->ipv4(),
            'location' => fake()->city(),
            'user_agent' => fake()->userAgent(),
            'device_type' => 'desktop',
            'login_time' => \millisecond(),
            'status' => 1,
            'msg' => null,
            'session_id' => fake()->uuid(),
        ];
    }
}
