<?php

namespace App\Http\Controllers;

use App\Services\PrayerSchedule;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class KontakController extends Controller
{
    /**
     * Data kontak ($siteContact) dibagikan ke semua halaman publik lewat AppServiceProvider.
     */
    public function index(PrayerSchedule $prayerSchedule): View
    {
        $today = CarbonImmutable::now('Asia/Jakarta');
        [
            'schedule' => $prayerScheduleData,
            'prayers' => $prayers,
            'next' => $nextPrayer,
        ] = $prayerSchedule->forDay($today);

        return view('pages.kontak', [
            'today' => $today,
            'prayerSchedule' => $prayerScheduleData,
            'prayers' => $prayers,
            'nextPrayer' => $nextPrayer,
        ]);
    }
}
