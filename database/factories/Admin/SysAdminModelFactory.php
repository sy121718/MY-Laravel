<?php

declare(strict_types=1);

namespace Database\Factories\Admin;

use App\Models\Admin\SysAdminModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<SysAdminModel>
 */
class SysAdminModelFactory extends Factory
{
    protected $model = SysAdminModel::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // 生成测试用户名，添加前缀确保不会是 'admin' 等特殊值
        $username = 'test_' . $this->faker->unique()->numerify('user_##');

        return [
            'username' => $username,
            'password' => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', // password
            'name' => $this->faker->name(),
            'avatar' => null,
            'email' => $this->faker->unique()->safeEmail(),
            'phone' => $this->faker->phoneNumber(),
            'status' => 1,
            'is_admin' => 0,
            'login_failure_count' => 0,
            'locked_until' => null,
            'last_failure_time' => null,
            'register_ip' => $this->faker->ipv4(),
            'register_location' => null,
            'last_login_ip' => null,
            'last_login_location' => null,
            'last_login_isp' => null,
            'last_login_time' => null,
            'create_by' => 1,
            'create_time' => now(),
            'update_by' => 1,
            'update_time' => now(),
            'deleted_at' => null,
        ];
    }
}
