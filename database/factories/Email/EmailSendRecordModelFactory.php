<?php

declare(strict_types=1);

namespace Database\Factories\Email;

use App\Models\Email\EmailSendRecordModel;
use Illuminate\Database\Eloquent\Factories\Factory;

class EmailSendRecordModelFactory extends Factory
{
    protected $model = EmailSendRecordModel::class;

    public function definition(): array
    {
        return [
            'to_email' => fake()->email(),
            'from_email' => fake()->email(),
            'subject' => fake()->sentence(),
            'content' => fake()->paragraph(),
            'status' => 1,
            'error_message' => null,
            'sent_time' => \millisecond(),
            'create_by' => 1,
            'create_time' => \millisecond(),
        ];
    }
}
