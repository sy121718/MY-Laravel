<?php

declare(strict_types=1);

namespace Database\Factories\Notice;

use App\Models\Notice\NoticeReadModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<NoticeReadModel>
 */
class NoticeReadModelFactory extends Factory
{
    protected $model = NoticeReadModel::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'notice_id' => 1,
            'user_id' => $this->faker->numberBetween(1, 100),
            'read_time' => $this->faker->dateTimeBetween('-1 month', 'now'),
        ];
    }
}
