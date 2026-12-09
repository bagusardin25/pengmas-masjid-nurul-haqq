<?php

namespace Database\Factories;

use App\Models\TpqSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TpqSchedule>
 */
class TpqScheduleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Kelas Sore',
            'days' => 'Senin–Jumat',
            'time' => '15.30–17.00 WIB',
            'sort_order' => 1,
        ];
    }
}
