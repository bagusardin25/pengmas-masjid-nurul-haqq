<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Mengambil daftar doa harian dari API myQuran (v2/doa/all & v2/doa/random)
 * dengan cadangan 10 doa statis resmi dari API yang sama bila layanan sedang gangguan.
 */
class DailyPrayerDuas
{
    private const ALL_ENDPOINT = 'https://api.myquran.com/v2/doa/all';

    private const RANDOM_ENDPOINT = 'https://api.myquran.com/v2/doa/random';

    private const CACHE_KEY = 'tv-display.daily-duas.v1';

    /**
     * Kata kunci doa yang kurang sesuai ditayangkan di layar publik masjid / ruang belajar anak TPQ.
     *
     * @var list<string>
     */
    private const EXCLUDED_TITLE_KEYWORDS = [
        'bersetubuh',
        'masuk wc',
        'keluar wc',
        'istinja',
        'tidak ada harapan sembuh',
    ];

    /**
     * Ambil daftar doa siap tayang di Layar TV (sudah diacak).
     *
     * @return list<array{title: string, arab: string, meaning: string, source: string}>
     */
    public function forTv(int $limit = 20): array
    {
        $pool = $this->fetchAllFromApi();

        if ($pool === []) {
            $single = $this->fetchSingleRandomFromApi();
            $pool = $this->fallbackDuas();

            if ($single !== null) {
                array_unshift($pool, $single);
            }
        }

        shuffle($pool);

        return array_slice($pool, 0, max(1, $limit));
    }

    /**
     * 10 doa pilihan statis yang diambil langsung dari https://api.myquran.com/v2/doa/all
     * sebagai cadangan otomatis ketika API tidak dapat dihubungi.
     *
     * @return list<array{title: string, arab: string, meaning: string, source: string}>
     */
    public function fallbackDuas(): array
    {
        return [
            [
                'title' => 'Doa Mohon Kebaikan Dunia dan Akhirat',
                'arab' => 'رَبَّنَا آتِنَا فِي الدُّنْيَا حَسَنَةً وَفِي الْآخِرَةِ حَسَنَةً وَقِنَا عَذَابَ النَّارِ',
                'meaning' => 'Ya Tuhan kami, berilah kami kebaikan di dunia dan kebaikan di akhirat, dan lindungilah kami dari azab neraka.',
                'source' => "Al-Qur'an",
            ],
            [
                'title' => 'Doa Diberi Keteguhan Iman',
                'arab' => 'رَبَّنَا لَا تُزِغْ قُلُوبَنَا بَعْدَ إِذْ هَدَيْتَنَا وَهَبْ لَنَا مِنْ لَدُنْكَ رَحْمَةً ۚ إِنَّكَ أَنْتَ الْوَهَّابُ',
                'meaning' => 'Ya Tuhan, janganlah Engkau jadikan hati kami condong kepada kesesatan sesudah Engkau berikan petunjuk kepada kami, dan karuniakanlah kepada kami rahmat dari sisi-Mu. Sungguh hanya Engkaulah Yang Maha Pemberi karunia.',
                'source' => "Al-Qur'an",
            ],
            [
                'title' => 'Doa Kelapangan Hati',
                'arab' => 'رَبِّ اشْرَحْ لِيْ صَدْرِيْ ۙ وَيَسِّرْ لِيْٓ اَمْرِيْ ۙ وَاحْلُلْ عُقْدَةً مِّنْ لِّسَانِيْ ۙ يَفْقَهُوْا قَوْلِيْ',
                'meaning' => 'Wahai Tuhanku, lapangkanlah dadaku, mudahkanlah untukku urusanku, dan lepaskanlah kekakuan dari lidahku, agar mereka mengerti perkataanku.',
                'source' => "Al-Qur'an",
            ],
            [
                'title' => 'Doa Mohon Ilmu yang Bermanfaat',
                'arab' => 'اللَّهُمَّ إنِّي أَسْأَلُكَ عِلْماً نَافِعاً، وَرِزْقاً طَيِّباً، وَعَمَلاً مُتَقَبَّلاً',
                'meaning' => 'Ya Allah, sesungguhnya aku memohon kepada-Mu ilmu yang bermanfaat, rezeki yang baik, dan amalan yang diterima.',
                'source' => 'Doa Harian',
            ],
            [
                'title' => 'Doa Keluar Rumah',
                'arab' => 'بِسْمِ اللهِ تَوَكَّلْتُ عَلَى اللهِ، لَا حَوْلَ وَلَا قُوَّةَ إِلَّا بِاللهِ',
                'meaning' => 'Dengan nama Allah, aku bertawakkal kepada Allah. Tiada daya dan kekuatan kecuali dengan Allah.',
                'source' => 'Doa Harian',
            ],
            [
                'title' => 'Doa Masuk Masjid',
                'arab' => 'اَللّٰهُمَّ افْتَحْ لِيْ اَبْوَابَ رَحْمَتِكَ',
                'meaning' => 'Ya Allah, bukalah untukku pintu-pintu rahmat-Mu.',
                'source' => 'Doa Harian',
            ],
            [
                'title' => 'Doa Keluar Masjid',
                'arab' => 'اَللّٰهُمَّ اِنِّى اَسْأَلُكَ مِنْ فَضْلِكَ',
                'meaning' => 'Ya Allah, sesungguhnya aku memohon keutamaan dari-Mu.',
                'source' => 'Doa Harian',
            ],
            [
                'title' => 'Doa Sesudah Wudhu',
                'arab' => 'أَشْهَدُ أَنْ لاَ إِلَهَ إِلاَّ اللَّهُ وَحْدَهُ لاَ شَرِيكَ لَهُ وَأَشْهَدُ أَنَّ مُحَمَّدًا عَبْدُهُ وَرَسُولُهُ. اللَّهُمَّ اجْعَلْنِى مِنَ التَّوَّابِينَ وَاجْعَلْنِى مِنَ الْمُتَطَهِّرِينَ وَاجْعَلنِى مِن عِبَادِكَ الصَّالِحِيْن',
                'meaning' => 'Aku bersaksi bahwa tiada Tuhan selain Allah Yang Maha Esa dan tiada sekutu bagi-Nya, dan aku bersaksi bahwa Muhammad adalah hamba dan utusan-Nya. Ya Allah, jadikanlah aku termasuk orang yang bertaubat, menyucikan diri, dan hamba-Mu yang saleh.',
                'source' => 'Ibadah',
            ],
            [
                'title' => 'Doa Setelah Mendengar Adzan',
                'arab' => 'اللّٰهُمَّ رَبَّ هٰذِهِ الدَّعْوَةِ التَّامَّةِ وَالصَّلَاةِ الْقَائِمَةِ آتِ سَيِّدَنَـامُحَمـَّدًا الْوَسِيلَةَ وَالْفَضِيلَةَ وَالدَّرَجَةَ الرَّفِيْعَةَ وَابْعَثْهُ مَقَامًا المَحْمُودًا الَّذِيْ وَعَدْتَهُ إِنَّكَ لَا تُخْلِفُ الْمِيْعَادَ',
                'meaning' => 'Ya Allah, Rabb pemilik seruan yang sempurna ini (adzan) dan sholat yang ditegakkan, berikanlah kepada Nabi Muhammad al-wasilah (kedudukan mulia di sisi-Mu) dan keutamaan, serta bangkitkanlah beliau pada tempat terpuji sebagaimana telah Engkau janjikan.',
                'source' => 'Ibadah',
            ],
            [
                'title' => 'Doa Kafarah Majlis',
                'arab' => 'سُبْحَانَكَ اللَّهُمَّ وَبِحَمْدِكَ، أَشْهَدُ أَنْ لاَ إِلَـٰهَ إِلاَّ أَنْتَ، أَسْتَغْفِرُكَ، وَأَتُوْبُ إِلَيْكَ',
                'meaning' => 'Maha Suci Engkau ya Allah, aku memuji-Mu. Aku bersaksi bahwa tidak ada sesembahan yang berhak disembah kecuali Engkau, aku minta ampun dan bertaubat kepada-Mu.',
                'source' => 'Doa Pilihan',
            ],
        ];
    }

    /**
     * @return list<array{title: string, arab: string, meaning: string, source: string}>
     */
    private function fetchAllFromApi(): array
    {
        $cached = Cache::get(self::CACHE_KEY);
        if (is_array($cached) && $cached !== []) {
            return $cached;
        }

        try {
            $response = Http::acceptJson()
                ->timeout(4)
                ->get(self::ALL_ENDPOINT)
                ->throw();

            $payload = $response->json();
            if (! is_array($payload) || ($payload['status'] ?? false) !== true || ! is_array($payload['data'] ?? null)) {
                return [];
            }

            $items = [];
            foreach ($payload['data'] as $raw) {
                $normalized = $this->normalizeItem($raw);
                if ($normalized !== null) {
                    $items[] = $normalized;
                }
            }

            if ($items !== []) {
                Cache::put(self::CACHE_KEY, $items, now()->addHours(12));
            }

            return $items;
        } catch (Throwable $exception) {
            Log::warning('Gagal memuat daftar doa dari API myQuran; menggunakan doa cadangan.', [
                'exception' => $exception->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * @return array{title: string, arab: string, meaning: string, source: string}|null
     */
    private function fetchSingleRandomFromApi(): ?array
    {
        try {
            $response = Http::acceptJson()
                ->timeout(3)
                ->get(self::RANDOM_ENDPOINT)
                ->throw();

            $payload = $response->json();
            if (! is_array($payload) || ($payload['status'] ?? false) !== true || ! is_array($payload['data'] ?? null)) {
                return null;
            }

            return $this->normalizeItem($payload['data']);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array{title: string, arab: string, meaning: string, source: string}|null
     */
    private function normalizeItem(mixed $raw): ?array
    {
        if (! is_array($raw)) {
            return null;
        }

        $title = trim((string) preg_replace('/\s+/', ' ', (string) ($raw['judul'] ?? '')));
        $arab = trim((string) preg_replace('/\s+/', ' ', (string) ($raw['doa'] ?? $raw['arab'] ?? '')));
        $meaning = trim((string) preg_replace('/\s+/', ' ', (string) ($raw['artinya'] ?? $raw['indo'] ?? '')));

        if ($title === '' || $arab === '' || $meaning === '') {
            return null;
        }

        // Saring doa yang terlalu panjang agar tetap terbaca jelas dari jarak jauh di layar TV.
        if (mb_strlen($arab) > 360 || mb_strlen($meaning) > 420) {
            return null;
        }

        $lowerTitle = mb_strtolower($title);
        foreach (self::EXCLUDED_TITLE_KEYWORDS as $keyword) {
            if (str_contains($lowerTitle, $keyword)) {
                return null;
            }
        }

        return [
            'title' => $title,
            'arab' => $arab,
            'meaning' => $meaning,
            'source' => $this->formatSource((string) ($raw['source'] ?? '')),
        ];
    }

    private function formatSource(string $source): string
    {
        return match (strtolower(trim($source))) {
            'quran' => "Al-Qur'an",
            'hadits' => 'Hadits',
            'harian' => 'Doa Harian',
            'ibadah' => 'Ibadah',
            'pilihan' => 'Doa Pilihan',
            'haji' => 'Haji & Umrah',
            default => 'Doa Harian',
        };
    }
}
