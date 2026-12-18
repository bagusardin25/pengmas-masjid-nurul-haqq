<?php

use App\Services\DailyPrayerDuas;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

test('daily prayer duas service provides 10 curated static fallback duas when API is unavailable', function () {
    $service = new DailyPrayerDuas;
    $fallbacks = $service->fallbackDuas();

    expect($fallbacks)->toHaveCount(10);

    foreach ($fallbacks as $dua) {
        expect($dua['title'])->not->toBe('')
            ->and($dua['arab'])->not->toBe('')
            ->and($dua['meaning'])->not->toBe('')
            ->and($dua['source'])->not->toBe('');
    }
});

test('daily prayer duas service filters inappropriate titles and normalizes myQuran API data', function () {
    Cache::flush();

    Http::fake([
        'https://api.myquran.com/v2/doa/all' => Http::response([
            'status' => true,
            'data' => [
                [
                    'judul' => "Doa Mohon\r\nKebaikan",
                    'doa' => 'رَبَّنَا آتِنَا فِي الدُّنْيَا حَسَنَةً',
                    'artinya' => 'Ya Tuhan kami, berilah kami kebaikan.',
                    'source' => 'quran',
                ],
                [
                    'judul' => 'Doa Masuk WC',
                    'doa' => 'اللهم إني أعوذ بك',
                    'artinya' => 'Ya Allah aku berlindung kepada-Mu.',
                    'source' => 'harian',
                ],
                [
                    'judul' => 'Doa Ketika Hendak Bersetubuh',
                    'doa' => 'بسم الله',
                    'artinya' => 'Dengan nama Allah.',
                    'source' => 'harian',
                ],
            ],
        ]),
    ]);

    $service = new DailyPrayerDuas;
    $result = $service->forTv(10);

    expect($result)->toHaveCount(1)
        ->and($result[0]['title'])->toBe('Doa Mohon Kebaikan')
        ->and($result[0]['source'])->toBe("Al-Qur'an");
});
