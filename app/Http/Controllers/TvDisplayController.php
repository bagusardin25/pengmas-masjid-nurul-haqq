<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\ContactSetting;
use App\Models\KitabSchedule;
use App\Models\RoutineActivity;
use App\Models\TvDisplaySetting;
use App\Services\DailyPrayerDuas;
use App\Services\PrayerSchedule;
use App\Services\QrCodeSvg;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class TvDisplayController extends Controller
{
    public function __invoke(
        Request $request,
        PrayerSchedule $prayerSchedule,
        QrCodeSvg $qrCode,
        DailyPrayerDuas $dailyDuas,
    ) {
        $now = CarbonImmutable::now('Asia/Jakarta');
        $prayerData = $prayerSchedule->forDay($now);
        $reportsUrl = route('ziswaf.laporan');
        $setting = TvDisplaySetting::resolved();
        $duas = $setting->show_doa_slide ? $dailyDuas->forTv(20) : [];

        $preview = match ($request->query('preview')) {
            'ikrar' => 'ikrar',
            'kitab' => 'kitab',
            'doa' => 'doa',
            default => null,
        };

        // Pada mode pratinjau doa, pastikan minimal 10 doa cadangan tetap dimuat walau toggle doa dimatikan.
        if ($preview === 'doa' && $duas === []) {
            $duas = $dailyDuas->forTv(10);
        }

        $prayers = array_values(array_filter(
            $prayerData['prayers'],
            fn (array $prayer): bool => $prayer['key'] !== 'terbit',
        ));

        $ikrarLines = $setting->ikrarLines();
        $ikrarActiveNow = $preview === 'ikrar' || ($preview === null && $setting->isIkrarActiveAt($now));

        $tvConfig = [
            'slideIntervalMs' => max(5, (int) $setting->slide_interval_seconds) * 1000,
            'showDoaSlide' => $setting->show_doa_slide || $preview === 'doa',
            'preview' => $preview,
            'duas' => $duas,
            'prayers' => array_map(
                fn (array $prayer): array => [
                    'key' => $prayer['key'],
                    'name' => $prayer['name'],
                    'time' => $prayer['time'],
                ],
                $prayers,
            ),
            'ikrar' => [
                'enabled' => (bool) $setting->ikrar_enabled,
                'days' => $setting->normalizedIkrarDays(),
                'windows' => $setting->ikrarScheduleWindows(),
            ],
        ];

        return view('pages.tv-display', [
            'today' => $now,
            'todayLabel' => $now->locale('id')->translatedFormat('l, j F Y'),
            'prayerSchedule' => $prayerData['schedule'],
            'prayers' => $prayers,
            'nextPrayer' => $prayerData['next'],
            'contact' => ContactSetting::query()->first(),
            'routines' => RoutineActivity::query()
                ->where('show_on_home', true)
                ->ordered()
                ->limit(4)
                ->get(),
            'kitabSchedules' => KitabSchedule::query()
                ->ordered()
                ->get(),
            'agendas' => Agenda::query()
                ->published()
                ->whereDate('date', '>=', $now->toDateString())
                ->orderBy('date')
                ->orderBy('id')
                ->limit(3)
                ->get(),
            'reportsUrl' => $reportsUrl,
            'reportsQrSvg' => $qrCode->svg($reportsUrl),
            'tvSetting' => $setting,
            'duas' => $duas,
            'initialDua' => $duas[0] ?? null,
            'ikrarLines' => $ikrarLines,
            'ikrarActiveNow' => $ikrarActiveNow,
            'previewMode' => $preview,
            'tvConfig' => $tvConfig,
        ]);
    }
}
