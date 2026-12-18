<?php

use App\Enums\PublicationStatus;
use App\Enums\Weekday;
use App\Models\Agenda;
use App\Models\KitabSchedule;
use App\Models\RoutineActivity;
use App\Models\TvDisplaySetting;
use App\Services\PrayerSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Cache::flush();
    // Jumat, 13 November 2026 pukul 10.00 WIB (di luar jam default Ikrar TPQ 16.00-16.15).
    $this->travelTo(CarbonImmutable::parse('2026-11-13 10:00:00', 'Asia/Jakarta'));
    Http::fake([
        'https://api.myquran.com/v3/sholat/*' => Http::response([
            'status' => true,
            'data' => [
                'kabko' => 'KAB. SIDOARJO',
                'jadwal' => [
                    '2026-11-13' => [
                        'tanggal' => 'Jumat, 13/11/2026',
                        'subuh' => '03:44',
                        'terbit' => '04:58',
                        'dzuhur' => '11:16',
                        'ashar' => '14:30',
                        'maghrib' => '17:27',
                        'isya' => '18:39',
                    ],
                ],
            ],
        ]),
        'https://api.myquran.com/v2/doa/all' => Http::response([
            'status' => true,
            'data' => [
                [
                    'judul' => 'Doa Dari API myQuran',
                    'doa' => 'رَبَّنَا آتِنَا فِي الدُّنْيَا حَسَنَةً',
                    'artinya' => 'Ya Tuhan kami, berilah kami kebaikan di dunia.',
                    'source' => 'quran',
                ],
            ],
        ]),
        'https://api.myquran.com/v2/doa/random' => Http::response(['status' => false], 500),
    ]);
});

test('TV display uses current published database content, QR report link, all kitab schedules, and daily dua slide', function () {
    RoutineActivity::factory()->create(['title' => 'Kajian rutin TV', 'schedule' => 'Ahad · 19.30 WIB']);
    RoutineActivity::factory()->create(['title' => 'Kegiatan internal', 'show_on_home' => false]);
    foreach (range(1, 6) as $i) {
        KitabSchedule::factory()->create([
            'title' => "Ngaji Kitab TV {$i}",
            'day' => Weekday::Sabtu,
            'time' => '18.00 WIB',
            'sort_order' => $i,
        ]);
    }
    Agenda::factory()->create([
        'title' => 'Agenda diterbitkan TV',
        'date' => '2026-11-20',
        'status' => PublicationStatus::Published,
    ]);
    Agenda::factory()->create([
        'title' => 'Agenda draf TV',
        'date' => '2026-11-21',
        'status' => PublicationStatus::Draft,
    ]);

    $reportsUrl = route('ziswaf.laporan');

    $this->get(route('tv.display'))
        ->assertOk()
        ->assertSee('images/icons/icon-512.png')
        ->assertSee('03:44')
        ->assertSee('18:39')
        ->assertDontSee('04:58')
        ->assertSee('Kajian rutin TV')
        ->assertSee('Ngaji Kitab TV 1')
        ->assertSee('Ngaji Kitab TV 6')
        ->assertSee('data-tv-slide="kitab"', false)
        ->assertSee('Agenda diterbitkan TV')
        ->assertDontSee('Agenda draf TV')
        ->assertDontSee('Jenis dana')
        ->assertSee('data-qr-url="'.$reportsUrl.'"', false)
        ->assertSee('href="'.$reportsUrl.'"', false)
        ->assertSee('<svg xmlns="http://www.w3.org/2000/svg"', false)
        ->assertSee('Doa Dari API myQuran')
        ->assertSee('aria-hidden="true"', false)
        ->assertDontSee('Belum ada laporan keuangan yang diterbitkan.')
        ->assertDontSee('Rp 23.122.000');
});

test('TV display falls back to 10 static duas when myQuran doa API fails', function () {
    Http::fake([
        'https://api.myquran.com/v3/sholat/*' => Http::response(['status' => false], 500),
        'https://api.myquran.com/v2/doa/*' => Http::response([], 500),
    ]);

    $response = $this->get(route('tv.display'))
        ->assertOk()
        ->assertSee('data-tv-slide="doa"', false);

    // Pastikan salah satu dari 10 doa cadangan muncul di konfigurasi JSON layar TV.
    $response->assertSee('Doa Masuk Masjid');
});

test('TV display activates Ikrar TPQ automatically during configured hours and preview mode', function () {
    TvDisplaySetting::factory()->create([
        'ikrar_enabled' => true,
        'ikrar_title' => 'Ikrar Santri TPQ Khusus',
        'ikrar_content' => "Rajin sholat sepanjang hayat.\nTak lupa mengaji setiap hari.",
        'ikrar_schedules' => [
            ['start' => '16:00', 'end' => '16:15'],
            ['start' => '18:00', 'end' => '18:15'],
        ],
        'ikrar_days' => [1, 2, 3, 4, 5], // Senin–Jumat
    ]);

    // Jumat pukul 16:05 WIB (sesi 1) → Ikrar TPQ aktif otomatis.
    $this->travelTo(CarbonImmutable::parse('2026-11-13 16:05:00', 'Asia/Jakarta'));
    $this->get(route('tv.display'))
        ->assertOk()
        ->assertSee('tv-screen is-ikrar-active', false)
        ->assertSee('Ikrar Santri TPQ Khusus')
        ->assertSee('Rajin sholat sepanjang hayat.');

    // Jumat pukul 18:05 WIB (sesi 2) → Ikrar TPQ juga aktif otomatis.
    $this->travelTo(CarbonImmutable::parse('2026-11-13 18:05:00', 'Asia/Jakarta'));
    $this->get(route('tv.display'))
        ->assertOk()
        ->assertSee('tv-screen is-ikrar-active', false);

    // Sabtu pukul 16:05 WIB → di luar hari aktif, tidak otomatis tampil.
    $this->travelTo(CarbonImmutable::parse('2026-11-14 16:05:00', 'Asia/Jakarta'));
    $this->get(route('tv.display'))
        ->assertOk()
        ->assertDontSee('tv-screen is-ikrar-active', false);

    // Mode pratinjau ?preview=ikrar tetap menampilkan Ikrar kapan pun.
    $this->get(route('tv.display', ['preview' => 'ikrar']))
        ->assertOk()
        ->assertSee('tv-screen is-ikrar-active', false)
        ->assertSee('Pratinjau Ikrar TPQ');
});

test('TV display clearly indicates unavailable prayer times and handles empty database content', function () {
    app()->instance(PrayerSchedule::class, new class extends PrayerSchedule
    {
        public function forDay(CarbonImmutable $now): array
        {
            return ['schedule' => null, 'prayers' => [], 'next' => null];
        }
    });

    $this->get(route('tv.display'))
        ->assertOk()
        ->assertSee('Jadwal salat belum tersedia')
        ->assertSee('Belum ada kegiatan rutin.')
        ->assertSee('Belum ada agenda yang diterbitkan.')
        ->assertSee('data-qr-url="'.route('ziswaf.laporan').'"', false)
        ->assertDontSee('Belum ada laporan keuangan yang diterbitkan.');
});
