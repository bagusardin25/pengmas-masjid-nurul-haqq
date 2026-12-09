<?php

namespace App\Http\Controllers;

use App\Models\TpqDocumentation;
use App\Models\TpqFaq;
use App\Models\TpqPage;
use App\Models\TpqPillar;
use App\Models\TpqSchedule;
use App\Services\PrayerSchedule;
use Carbon\CarbonImmutable;

class TpqController extends Controller
{
    public function index(PrayerSchedule $prayerSchedule)
    {
        $today = CarbonImmutable::now('Asia/Jakarta');
        [
            'schedule' => $prayerScheduleData,
            'prayers' => $prayers,
            'next' => $nextPrayer,
        ] = $prayerSchedule->forDay($today);

        return view('pages.tpq', [
            'tpq' => TpqPage::current(),
            'schedules' => TpqSchedule::query()->ordered()->get(),
            'pillars' => TpqPillar::query()->ordered()->get(),
            'faqs' => TpqFaq::query()->ordered()->get(),
            'documentations' => TpqDocumentation::query()->with('image')->ordered()->get(),
            'today' => $today,
            'prayerSchedule' => $prayerScheduleData,
            'prayers' => $prayers,
            'nextPrayer' => $nextPrayer,
        ]);
    }
}
