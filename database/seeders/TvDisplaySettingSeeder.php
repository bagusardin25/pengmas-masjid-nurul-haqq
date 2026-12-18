<?php

namespace Database\Seeders;

use App\Models\TvDisplaySetting;
use Illuminate\Database\Seeder;

class TvDisplaySettingSeeder extends Seeder
{
    public function run(): void
    {
        if (TvDisplaySetting::current() !== null) {
            return;
        }

        TvDisplaySetting::query()->create([
            'slide_interval_seconds' => TvDisplaySetting::DEFAULT_SLIDE_INTERVAL,
            'show_doa_slide' => true,
            'ikrar_enabled' => true,
            'ikrar_title' => TvDisplaySetting::DEFAULT_IKRAR_TITLE,
            'ikrar_subtitle' => TvDisplaySetting::DEFAULT_IKRAR_SUBTITLE,
            'ikrar_content' => TvDisplaySetting::defaultIkrarContent(),
            'ikrar_schedules' => TvDisplaySetting::DEFAULT_IKRAR_SCHEDULES,
            'ikrar_days' => TvDisplaySetting::DEFAULT_IKRAR_DAYS,
        ]);
    }
}
