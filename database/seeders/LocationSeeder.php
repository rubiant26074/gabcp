<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $locations = [
            'Pabrik Deltamas',
            'Pabrik Delta Silicon',
            'Pabrik Citarik',
            'Gudang MBJ',
            'Rumah Ambrosia Simpruk',
        ];

        foreach ($locations as $name) {
            Location::query()->firstOrCreate(
                ['name' => $name],
                ['is_active' => true]
            );
        }
    }
}
