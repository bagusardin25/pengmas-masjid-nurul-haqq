<?php

namespace App\Http\Controllers;

use App\Models\AboutPage;
use App\Models\AboutRole;
use App\Models\AboutStat;
use App\Models\Facility;
use App\Models\OrganizationMember;
use App\Services\PrayerSchedule;
use Carbon\CarbonImmutable;

class ProfilController extends Controller
{
    public function index(PrayerSchedule $prayerSchedule)
    {
        $today = CarbonImmutable::now('Asia/Jakarta');
        [
            'schedule' => $prayerScheduleData,
            'prayers' => $prayers,
            'next' => $nextPrayer,
        ] = $prayerSchedule->forDay($today);

        return view('pages.profil', [
            'about' => AboutPage::current(),
            'stats' => AboutStat::query()->ordered()->get(),
            'roles' => AboutRole::query()->ordered()->get(),
            'facilities' => Facility::query()->where('is_active', true)->ordered()->get(),
            'members' => OrganizationMember::query()->where('is_active', true)->ordered()->get(),
            'today' => $today,
            'prayerSchedule' => $prayerScheduleData,
            'prayers' => $prayers,
            'nextPrayer' => $nextPrayer,
        ]);
    }
}
