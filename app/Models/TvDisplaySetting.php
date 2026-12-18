<?php

namespace App\Models;

use App\Models\Concerns\HasSingleRow;
use Carbon\CarbonImmutable;
use Database\Factories\TvDisplaySettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TvDisplaySetting extends Model
{
    /** @use HasFactory<TvDisplaySettingFactory> */
    use HasFactory, HasSingleRow;

    public const DEFAULT_SLIDE_INTERVAL = 15;

    public const DEFAULT_IKRAR_TITLE = 'Ikrar Santri TPQ Masjid Nurul Haqq';

    public const DEFAULT_IKRAR_SUBTITLE = 'Dibaca bersama sebelum memulai kegiatan mengaji';

    public const DEFAULT_IKRAR_DAYS = [1, 2, 3, 4, 5];

    /**
     * @var list<array{start: string, end: string}>
     */
    public const DEFAULT_IKRAR_SCHEDULES = [
        ['start' => '16:00', 'end' => '16:15'],
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'slide_interval_seconds',
        'show_doa_slide',
        'ikrar_enabled',
        'ikrar_title',
        'ikrar_subtitle',
        'ikrar_content',
        'ikrar_schedules',
        'ikrar_days',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'slide_interval_seconds' => 'integer',
            'show_doa_slide' => 'boolean',
            'ikrar_enabled' => 'boolean',
            'ikrar_schedules' => 'array',
            'ikrar_days' => 'array',
        ];
    }

    public static function defaultIkrarContent(): string
    {
        return implode("\n", [
            'Rajin sholat sepanjang hayat.',
            'Tak lupa mengaji setiap hari.',
            'Berbakti kepada ayah dan ibu.',
            'Taat dan hormat kepada guru.',
            'Menuntut ilmu tiada jemu.',
            'Setia kawan dan suka memaafkan.',
        ]);
    }

    /**
     * @return array<int, string>
     */
    public static function weekdayOptions(): array
    {
        return [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Ahad',
        ];
    }

    /**
     * Ambil pengaturan tersimpan atau nilai bawaan jika belum pernah diisi admin.
     */
    public static function resolved(): self
    {
        return static::current() ?? new self([
            'slide_interval_seconds' => self::DEFAULT_SLIDE_INTERVAL,
            'show_doa_slide' => true,
            'ikrar_enabled' => true,
            'ikrar_title' => self::DEFAULT_IKRAR_TITLE,
            'ikrar_subtitle' => self::DEFAULT_IKRAR_SUBTITLE,
            'ikrar_content' => self::defaultIkrarContent(),
            'ikrar_schedules' => self::DEFAULT_IKRAR_SCHEDULES,
            'ikrar_days' => self::DEFAULT_IKRAR_DAYS,
        ]);
    }

    /**
     * Pecah isi ikrar menjadi baris-baris bersih untuk ditampilkan bernomor di TV.
     *
     * @return list<string>
     */
    public function ikrarLines(): array
    {
        $raw = (string) ($this->ikrar_content ?: self::defaultIkrarContent());
        $lines = preg_split('/\R+/', $raw) ?: [];
        $cleaned = [];

        foreach ($lines as $line) {
            $trimmed = trim(preg_replace('/^\s*(?:\d+[.)]\s*|[-•]\s*)/u', '', $line) ?? '');
            if ($trimmed !== '') {
                $cleaned[] = $trimmed;
            }
        }

        return $cleaned;
    }

    /**
     * Daftar hari aktif (1=Senin .. 7=Ahad). Kosong berarti berlaku setiap hari.
     *
     * @return list<int>
     */
    public function normalizedIkrarDays(): array
    {
        if (! is_array($this->ikrar_days) || $this->ikrar_days === []) {
            return [];
        }

        $days = array_values(array_unique(array_filter(
            array_map('intval', $this->ikrar_days),
            fn (int $day): bool => $day >= 1 && $day <= 7,
        )));
        sort($days);

        return $days;
    }

    /**
     * Daftar slot jam tampil Ikrar TPQ yang valid (diurutkan dari jam paling awal).
     *
     * @return list<array{start: string, end: string}>
     */
    public function ikrarScheduleWindows(): array
    {
        $raw = is_array($this->ikrar_schedules) ? $this->ikrar_schedules : [];
        $windows = [];

        foreach ($raw as $slot) {
            if (! is_array($slot)) {
                continue;
            }

            $start = trim((string) ($slot['start'] ?? ''));
            $end = trim((string) ($slot['end'] ?? ''));

            if (self::toMinutes($start) !== null && self::toMinutes($end) !== null && $end > $start) {
                $windows[] = ['start' => $start, 'end' => $end];
            }
        }

        usort($windows, fn (array $a, array $b): int => strcmp($a['start'], $b['start']));

        return $windows;
    }

    /**
     * Cek apakah Ikrar TPQ sedang aktif pada waktu tertentu (Asia/Jakarta).
     */
    public function isIkrarActiveAt(CarbonImmutable $now): bool
    {
        if (! $this->ikrar_enabled) {
            return false;
        }

        $days = $this->normalizedIkrarDays();
        if ($days !== [] && ! in_array($now->dayOfWeekIso, $days, true)) {
            return false;
        }

        $currentMinutes = ($now->hour * 60) + $now->minute;

        foreach ($this->ikrarScheduleWindows() as $window) {
            $start = self::toMinutes($window['start']);
            $end = self::toMinutes($window['end']);

            if ($start === null || $end === null || $end <= $start) {
                continue;
            }

            if ($currentMinutes >= $start && $currentMinutes < $end) {
                return true;
            }
        }

        return false;
    }

    public function ikrarScheduleSummary(): string
    {
        if (! $this->ikrar_enabled) {
            return 'Nonaktif';
        }

        $slots = array_map(
            fn (array $slot): string => str_replace(':', '.', $slot['start']).'–'.str_replace(':', '.', $slot['end']).' WIB',
            $this->ikrarScheduleWindows(),
        );

        $days = $this->normalizedIkrarDays();
        $dayLabel = match (true) {
            $days === [] || count($days) === 7 => 'Setiap hari',
            $days === [1, 2, 3, 4, 5] => 'Senin–Jumat',
            default => implode(', ', array_map(fn (int $d): string => self::weekdayOptions()[$d], $days)),
        };

        return ($slots !== [] ? implode(', ', $slots) : 'Belum diatur').' · '.$dayLabel;
    }

    private static function toMinutes(string $hhmm): ?int
    {
        if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $hhmm, $matches) !== 1) {
            return null;
        }

        return ((int) $matches[1] * 60) + (int) $matches[2];
    }
}
