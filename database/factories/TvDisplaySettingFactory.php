<?php

namespace Database\Factories;

use App\Models\TvDisplaySetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TvDisplaySetting>
 */
class TvDisplaySettingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'slide_interval_seconds' => TvDisplaySetting::DEFAULT_SLIDE_INTERVAL,
            'show_doa_slide' => true,
            'ikrar_enabled' => true,
            'ikrar_title' => TvDisplaySetting::DEFAULT_IKRAR_TITLE,
            'ikrar_subtitle' => TvDisplaySetting::DEFAULT_IKRAR_SUBTITLE,
            'ikrar_content' => TvDisplaySetting::defaultIkrarContent(),
            'ikrar_schedules' => TvDisplaySetting::DEFAULT_IKRAR_SCHEDULES,
            'ikrar_days' => TvDisplaySetting::DEFAULT_IKRAR_DAYS,
        ];
    }
}
