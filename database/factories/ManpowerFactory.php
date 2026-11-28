<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Manpower;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Manpower>
 */
class ManpowerFactory extends Factory
{
    public function definition(): array
    {
        $divisions = [
            'Teknisi Listrik',
            'Teknisi AC',
            'Kebersihan',
            'Kurir & Logistik',
            'Security & Maintenance',
        ];

        $colors = ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', '#EC4899'];

        return [
            'name' => fake('id_ID')->name(),
            'code' => 'GA-'.fake()->unique()->numerify('###'),
            'division' => fake()->randomElement($divisions),
            'phone' => '08'.fake()->numerify('##########'),
            'avatar_color' => fake()->randomElement($colors),
            'is_active' => true,
            'notes' => null,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
