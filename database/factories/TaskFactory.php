<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TaskScheduleType;
use App\Enums\TaskStatus;
use App\Models\Manpower;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'manpower_id' => Manpower::factory(),
            'fixed_schedule_id' => null,
            'created_by' => null,
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->sentence(),
            'schedule_type' => TaskScheduleType::Adhoc,
            'status' => TaskStatus::Pending,
            'scheduled_date' => now()->toDateString(),
            'scheduled_start_time' => now()->format('H:i:00'),
            'estimated_minutes' => fake()->randomElement([15, 30, 45, 60]),
            'started_at' => null,
            'target_finish_at' => null,
            'completed_at' => null,
            'notes' => null,
        ];
    }

    public function inProgress(int $minutesElapsed = 10): static
    {
        return $this->state(function (array $attributes) use ($minutesElapsed): array {
            $startedAt = now()->subMinutes($minutesElapsed);
            $estimated = (int) ($attributes['estimated_minutes'] ?? 30);

            return [
                'status' => TaskStatus::InProgress,
                'started_at' => $startedAt,
                'target_finish_at' => $startedAt->copy()->addMinutes($estimated),
            ];
        });
    }

    public function completed(): static
    {
        return $this->state(function (array $attributes): array {
            $startedAt = now()->subMinutes(45);
            $estimated = (int) ($attributes['estimated_minutes'] ?? 30);

            return [
                'status' => TaskStatus::Completed,
                'started_at' => $startedAt,
                'target_finish_at' => $startedAt->copy()->addMinutes($estimated),
                'completed_at' => now()->subMinutes(10),
            ];
        });
    }
}
