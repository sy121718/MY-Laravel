<?php

declare(strict_types=1);

namespace Database\Factories\Notice;

use App\Models\Notice\NoticeTargetModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<NoticeTargetModel>
 */
class NoticeTargetModelFactory extends Factory
{
    protected $model = NoticeTargetModel::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'notice_id' => 1,
            'target_type' => $this->faker->numberBetween(1, 3), // tinyint(4), 1=role, 2=department, 3=user
            'target_id' => $this->faker->numberBetween(1, 100),
        ];
    }
}
