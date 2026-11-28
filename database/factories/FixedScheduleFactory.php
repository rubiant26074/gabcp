<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ScheduleFrequency;
use App\Models\FixedSchedule;
use App\Models\Manpower;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FixedSchedule>
 */
class FixedScheduleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'manpower_id' => Manpower::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->sentence(),
            'frequency' => ScheduleFrequency::Daily,
            'day_of_week' => null,
            'day_of_month' => null,
            'start_time' => '08:00:00',
            'estimated_minutes' => fake()->randomElement([15, 30, 45, 60, 90]),
            'is_active' => true,
        ];
    }

    public function weekly(int $dayOfWeek = 1): static
    {
        return $this->state(fn (array $attributes) => [
            'frequency' => ScheduleFrequency::Weekly,
            'day_of_week' => $dayOfWeek,
            'day_of_month' => null,
        ]);
    }

    public function monthly(int $dayOfMonth = 1): static
    {
        return $this->state(fn (array $attributes) => [
            'frequency' => ScheduleFrequency::Monthly,
            'day_of_week' => null,
            'day_of_month' => $dayOfMonth,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
