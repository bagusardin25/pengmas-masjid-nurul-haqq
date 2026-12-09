<?php

namespace App\Services;

use App\Models\GalleryVideo;
use App\Models\YoutubeChannel;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use SimpleXMLElement;
use Throwable;

/**
 * Menyinkronkan video terbaru dari sebuah channel YouTube ke tabel gallery_videos.
 *
 * - Jika YOUTUBE_API_KEY diisi: memakai YouTube Data API v3 (channels → playlistItems → videos),
 *   hemat kuota (~3 unit per sinkronisasi), mendukung hingga 50 video terbaru + durasi akurat + filter Shorts.
 * - Jika YOUTUBE_API_KEY kosong: fallback ke RSS Feed resmi YouTube (gratis, tanpa kuota, hingga 15 video terbaru).
 * - Deduplikasi berdasarkan youtube_id, sehingga video yang sudah ditambah manual lewat URL tidak pernah dobel.
 */
class YoutubeChannelSync
{
    private const TIMEOUT_SECONDS = 8;

    private const SHORTS_MAX_SECONDS = 60;

    /**
     * Mengenali channel dari link channel, @handle, channel ID (UC...), atau nama channel.
     *
     * @return array{channel_id: string, title: ?string, uploads_playlist_id: string}
     */
    public function resolveChannel(string $rawInput): array
    {
        $input = trim($rawInput);

        if ($input === '') {
            throw new RuntimeException('Masukkan tautan, @handle, atau nama channel YouTube.');
        }

        $directId = self::extractChannelId($input);
        $handle = self::extractHandle($input);

        if (filled(config('services.youtube.key'))) {
            return $this->resolveViaApi($input, $directId, $handle);
        }

        return $this->resolveWithoutApiKey($input, $directId, $handle);
    }

    /**
     * Tarik video terbaru dari channel dan simpan yang belum ada di gallery_videos.
     *
     * @return array{added: int, skipped_existing: int, skipped_shorts: int, total_fetched: int, method: string, summary: string}
     */
    public function sync(YoutubeChannel $channel): array
    {
        if (! $channel->isConfigured()) {
            throw new RuntimeException('Channel YouTube belum diatur.');
        }

        try {
            if (blank($channel->channel_id) || blank($channel->uploads_playlist_id)) {
                $resolved = $this->resolveChannel((string) $channel->channel_input);
                $channel->fill([
                    'channel_id' => $resolved['channel_id'],
                    'channel_title' => $resolved['title'] ?? $channel->channel_title,
                    'uploads_playlist_id' => $resolved['uploads_playlist_id'],
                ]);
            }

            $limit = max(1, min(50, (int) $channel->max_videos));
            $useApi = filled(config('services.youtube.key'));

            $fetched = $useApi
                ? $this->fetchVideosViaApi($channel, $limit)
                : $this->fetchVideosViaRss($channel, $limit);

            $videos = $fetched['videos'];
            $skippedShorts = $fetched['skipped_shorts'];

            $ids = array_column($videos, 'youtube_id');
            $existingIds = $ids === []
                ? []
                : GalleryVideo::query()->whereIn('youtube_id', $ids)->pluck('youtube_id')->all();
            $existingLookup = array_flip($existingIds);

            $sortOrder = (int) GalleryVideo::query()->max('sort_order');
            $added = 0;
            $skippedExisting = 0;

            foreach ($videos as $video) {
                if (isset($existingLookup[$video['youtube_id']])) {
                    $skippedExisting++;

                    continue;
                }

                GalleryVideo::create([
                    'youtube_id' => $video['youtube_id'],
                    'youtube_url' => 'https://www.youtube.com/watch?v='.$video['youtube_id'],
                    'title' => mb_substr($video['title'], 0, 255),
                    'duration' => $video['duration'],
                    'category_id' => $channel->default_category_id,
                    'description' => $video['description'],
                    'date' => $video['date'],
                    'status' => $channel->default_status,
                    'source' => GalleryVideo::SOURCE_CHANNEL,
                    'sort_order' => ++$sortOrder,
                ]);

                $existingLookup[$video['youtube_id']] = true;
                $added++;
            }

            $method = $useApi ? 'api' : 'rss';
            $summary = $this->formatSummary($added, $skippedExisting, $skippedShorts, $method);

            $channel->fill([
                'last_synced_at' => now(),
                'last_sync_summary' => $summary,
                'last_sync_error' => null,
            ])->save();

            return [
                'added' => $added,
                'skipped_existing' => $skippedExisting,
                'skipped_shorts' => $skippedShorts,
                'total_fetched' => count($videos),
                'method' => $method,
                'summary' => $summary,
            ];
        } catch (RuntimeException $exception) {
            $channel->forceFill([
                'last_sync_error' => mb_substr($exception->getMessage(), 0, 255),
            ])->save();

            throw $exception;
        }
    }

    /**
     * @return array{channel_id: string, title: ?string, uploads_playlist_id: string}
     */
    private function resolveViaApi(string $input, ?string $directId, ?string $handle): array
    {
        $apiKey = (string) config('services.youtube.key');

        if ($directId !== null) {
            $item = $this->queryChannelApi(['id' => $directId, 'key' => $apiKey]);
            if ($item !== null) {
                return $this->extractApiChannelInfo($item);
            }
        }

        if ($handle !== null) {
            $item = $this->queryChannelApi(['forHandle' => $handle, 'key' => $apiKey]);
            if ($item !== null) {
                return $this->extractApiChannelInfo($item);
            }
        }

        // Nama channel bebas atau URL lama (/c/..., /user/...) → cari channel lewat API.
        $query = self::extractCustomSlug($input) ?? $input;

        try {
            $search = Http::timeout(self::TIMEOUT_SECONDS)->get('https://www.googleapis.com/youtube/v3/search', [
                'part' => 'snippet',
                'type' => 'channel',
                'maxResults' => 1,
                'q' => $query,
                'key' => $apiKey,
            ]);
        } catch (Throwable) {
            throw new RuntimeException('YouTube tidak dapat dihubungi saat mencari channel. Coba beberapa saat lagi.');
        }

        if (! $search->successful()) {
            throw new RuntimeException('Gagal mencari channel di YouTube API (kode '.$search->status().'). Periksa YOUTUBE_API_KEY.');
        }

        $foundId = $search->json('items.0.id.channelId') ?? $search->json('items.0.snippet.channelId');

        if (! is_string($foundId) || $foundId === '') {
            throw new RuntimeException('Channel YouTube tidak ditemukan. Pastikan tautan, @handle, atau nama channel benar.');
        }

        $item = $this->queryChannelApi(['id' => $foundId, 'key' => $apiKey]);

        if ($item === null) {
            return [
                'channel_id' => $foundId,
                'title' => $search->json('items.0.snippet.title'),
                'uploads_playlist_id' => self::uploadsPlaylistId($foundId),
            ];
        }

        return $this->extractApiChannelInfo($item);
    }

    /**
     * @param  array<string, string>  $params
     * @return array<string, mixed>|null
     */
    private function queryChannelApi(array $params): ?array
    {
        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)->get('https://www.googleapis.com/youtube/v3/channels', [
                'part' => 'snippet,contentDetails',
                ...$params,
            ]);
        } catch (Throwable) {
            throw new RuntimeException('YouTube tidak dapat dihubungi saat memeriksa channel. Coba beberapa saat lagi.');
        }

        if (! $response->successful()) {
            throw new RuntimeException('Gagal menghubungi YouTube API (kode '.$response->status().'). Periksa YOUTUBE_API_KEY.');
        }

        $item = $response->json('items.0');

        return is_array($item) ? $item : null;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{channel_id: string, title: ?string, uploads_playlist_id: string}
     */
    private function extractApiChannelInfo(array $item): array
    {
        $channelId = (string) ($item['id'] ?? '');
        $title = isset($item['snippet']['title']) ? trim((string) $item['snippet']['title']) : null;
        $uploads = (string) ($item['contentDetails']['relatedPlaylists']['uploads'] ?? '');

        return [
            'channel_id' => $channelId,
            'title' => $title !== '' ? $title : null,
            'uploads_playlist_id' => $uploads !== '' ? $uploads : self::uploadsPlaylistId($channelId),
        ];
    }

    /**
     * Resolusi channel tanpa API key: membaca halaman channel YouTube atau RSS feed untuk mendapatkan UC... ID.
     *
     * @return array{channel_id: string, title: ?string, uploads_playlist_id: string}
     */
    private function resolveWithoutApiKey(string $input, ?string $directId, ?string $handle): array
    {
        if ($directId !== null) {
            $title = $this->fetchRssChannelTitle($directId);

            return [
                'channel_id' => $directId,
                'title' => $title,
                'uploads_playlist_id' => self::uploadsPlaylistId($directId),
            ];
        }

        $pageUrl = match (true) {
            $handle !== null => 'https://www.youtube.com/@'.$handle,
            (bool) preg_match('~^https?://(?:www\.|m\.)?youtube\.com/~i', $input) => $input,
            ! str_contains($input, ' ') => 'https://www.youtube.com/@'.ltrim($input, '@'),
            default => null,
        };

        if ($pageUrl === null) {
            throw new RuntimeException('Tanpa YOUTUBE_API_KEY, masukkan tautan channel (mis. https://www.youtube.com/@nama) atau @handle channel.');
        }

        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (compatible; MasjidNurulHaqqBot/1.0)',
                    'Accept-Language' => 'id,en;q=0.8',
                    'Cookie' => 'CONSENT=YES+1',
                ])
                ->get($pageUrl);
        } catch (Throwable) {
            throw new RuntimeException('YouTube tidak dapat dihubungi saat membaca halaman channel. Coba beberapa saat lagi.');
        }

        if (! $response->successful()) {
            throw new RuntimeException('Channel YouTube tidak ditemukan. Periksa kembali tautan atau @handle channel.');
        }

        $html = $response->body();
        $channelId = null;

        foreach ([
            '/"externalId":"(UC[A-Za-z0-9_-]{22})"/',
            '/"channelId":"(UC[A-Za-z0-9_-]{22})"/',
            '~https://www\.youtube\.com/channel/(UC[A-Za-z0-9_-]{22})~',
        ] as $pattern) {
            if (preg_match($pattern, $html, $matches) === 1) {
                $channelId = $matches[1];
                break;
            }
        }

        if ($channelId === null) {
            throw new RuntimeException('ID channel YouTube tidak dapat dibaca. Coba salin tautan channel yang diawali https://www.youtube.com/channel/UC... atau isi YOUTUBE_API_KEY.');
        }

        $title = null;
        if (preg_match('/<meta\s+property="og:title"\s+content="([^"]+)"/i', $html, $matches) === 1) {
            $title = html_entity_decode(trim($matches[1]), ENT_QUOTES | ENT_HTML5);
        }

        return [
            'channel_id' => $channelId,
            'title' => $title ?: $this->fetchRssChannelTitle($channelId),
            'uploads_playlist_id' => self::uploadsPlaylistId($channelId),
        ];
    }

    /**
     * @return array{videos: list<array{youtube_id: string, title: string, duration: ?string, description: ?string, date: ?string}>, skipped_shorts: int}
     */
    private function fetchVideosViaApi(YoutubeChannel $channel, int $limit): array
    {
        $apiKey = (string) config('services.youtube.key');
        $playlistId = $channel->uploads_playlist_id ?: self::uploadsPlaylistId((string) $channel->channel_id);

        try {
            $playlistResponse = Http::timeout(self::TIMEOUT_SECONDS)->get('https://www.googleapis.com/youtube/v3/playlistItems', [
                'part' => 'snippet,contentDetails',
                'playlistId' => $playlistId,
                'maxResults' => $limit,
                'key' => $apiKey,
            ]);
        } catch (Throwable) {
            throw new RuntimeException('YouTube tidak dapat dihubungi saat mengambil daftar video.');
        }

        if (! $playlistResponse->successful()) {
            throw new RuntimeException('Gagal mengambil daftar video dari YouTube API (kode '.$playlistResponse->status().').');
        }

        $items = $playlistResponse->json('items');
        if (! is_array($items) || $items === []) {
            return ['videos' => [], 'skipped_shorts' => 0];
        }

        $candidates = [];
        foreach ($items as $item) {
            $videoId = (string) ($item['contentDetails']['videoId'] ?? $item['snippet']['resourceId']['videoId'] ?? '');
            $title = trim((string) ($item['snippet']['title'] ?? ''));

            if ($videoId === '' || $title === '' || in_array($title, ['Private video', 'Deleted video'], true)) {
                continue;
            }

            $candidates[$videoId] = [
                'youtube_id' => $videoId,
                'title' => $title,
                'published_at' => $item['contentDetails']['videoPublishedAt'] ?? $item['snippet']['publishedAt'] ?? null,
                'description' => $item['snippet']['description'] ?? null,
            ];
        }

        if ($candidates === []) {
            return ['videos' => [], 'skipped_shorts' => 0];
        }

        // Ambil durasi dan status live seluruh video dalam 1 permintaan batch (hanya 1 unit kuota).
        $detailsById = [];
        try {
            $detailsResponse = Http::timeout(self::TIMEOUT_SECONDS)->get('https://www.googleapis.com/youtube/v3/videos', [
                'part' => 'contentDetails,snippet',
                'id' => implode(',', array_keys($candidates)),
                'key' => $apiKey,
            ]);

            if ($detailsResponse->successful()) {
                foreach ((array) $detailsResponse->json('items') as $detail) {
                    if (is_array($detail) && isset($detail['id'])) {
                        $detailsById[(string) $detail['id']] = $detail;
                    }
                }
            }
        } catch (Throwable) {
            // Jika permintaan detail gagal, lanjutkan dengan data dasar dari playlistItems.
        }

        $videos = [];
        $skippedShorts = 0;

        foreach ($candidates as $videoId => $candidate) {
            $detail = $detailsById[$videoId] ?? null;

            // Lewati jadwal live streaming yang belum dimulai.
            if (($detail['snippet']['liveBroadcastContent'] ?? null) === 'upcoming') {
                continue;
            }

            $seconds = isset($detail['contentDetails']['duration'])
                ? YoutubeMetadata::parseIsoDuration((string) $detail['contentDetails']['duration'])
                : null;

            if ($channel->skip_shorts && $seconds !== null && $seconds > 0 && $seconds <= self::SHORTS_MAX_SECONDS) {
                $skippedShorts++;

                continue;
            }

            $videos[] = [
                'youtube_id' => $videoId,
                'title' => $candidate['title'],
                'duration' => $seconds !== null && $seconds > 0 ? YoutubeMetadata::formatDuration($seconds) : null,
                'description' => self::cleanDescription($candidate['description']),
                'date' => self::parseDate($candidate['published_at']),
            ];
        }

        return ['videos' => $videos, 'skipped_shorts' => $skippedShorts];
    }

    /**
     * Fallback gratis tanpa API key memakai RSS Feed resmi YouTube (maks. 15 video terbaru).
     *
     * @return array{videos: list<array{youtube_id: string, title: string, duration: ?string, description: ?string, date: ?string}>, skipped_shorts: int}
     */
    private function fetchVideosViaRss(YoutubeChannel $channel, int $limit): array
    {
        $xml = $this->fetchRssFeed((string) $channel->channel_id);

        if ($xml === null) {
            throw new RuntimeException('Gagal mengambil daftar video dari RSS Feed YouTube. Coba lagi nanti atau isi YOUTUBE_API_KEY.');
        }

        $feedTitle = trim((string) $xml->title);
        if (blank($channel->channel_title) && $feedTitle !== '') {
            $channel->channel_title = $feedTitle;
        }

        $videos = [];
        $skippedShorts = 0;

        foreach ($xml->entry as $entry) {
            if (count($videos) >= $limit) {
                break;
            }

            $yt = $entry->children('http://www.youtube.com/xml/schemas/2015');
            $media = $entry->children('http://search.yahoo.com/mrss/');

            $videoId = trim((string) $yt->videoId);
            $title = trim((string) $entry->title);

            if ($videoId === '' || $title === '') {
                continue;
            }

            $href = (string) ($entry->link['href'] ?? '');
            if ($channel->skip_shorts && str_contains($href, '/shorts/')) {
                $skippedShorts++;

                continue;
            }

            $rawDescription = isset($media->group->description) ? (string) $media->group->description : null;

            $videos[] = [
                'youtube_id' => $videoId,
                'title' => $title,
                'duration' => null,
                'description' => self::cleanDescription($rawDescription),
                'date' => self::parseDate((string) $entry->published),
            ];
        }

        return ['videos' => $videos, 'skipped_shorts' => $skippedShorts];
    }

    private function fetchRssChannelTitle(string $channelId): ?string
    {
        $xml = $this->fetchRssFeed($channelId);
        $title = $xml ? trim((string) $xml->title) : '';

        return $title !== '' ? $title : null;
    }

    private function fetchRssFeed(string $channelId): ?SimpleXMLElement
    {
        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)->get('https://www.youtube.com/feeds/videos.xml', [
                'channel_id' => $channelId,
            ]);
        } catch (Throwable) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($response->body(), SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $xml instanceof SimpleXMLElement ? $xml : null;
    }

    private function formatSummary(int $added, int $skippedExisting, int $skippedShorts, string $method): string
    {
        if ($added === 0 && $skippedExisting > 0) {
            return 'Semua video sudah terbaru ('.$skippedExisting.' video sudah tersimpan).';
        }

        $parts = [];

        if ($added > 0) {
            $parts[] = $added.' video baru ditambahkan';
        } else {
            $parts[] = 'Belum ada video baru';
        }

        if ($skippedExisting > 0) {
            $parts[] = $skippedExisting.' sudah tersimpan';
        }

        if ($skippedShorts > 0) {
            $parts[] = $skippedShorts.' video pendek dilewati';
        }

        return implode(' · ', $parts).'.';
    }

    public static function extractChannelId(string $input): ?string
    {
        if (preg_match('/^(UC[A-Za-z0-9_-]{22})$/', $input, $matches) === 1) {
            return $matches[1];
        }

        if (preg_match('~youtube\.com/channel/(UC[A-Za-z0-9_-]{22})~i', $input, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }

    public static function extractHandle(string $input): ?string
    {
        if (preg_match('/^@([A-Za-z0-9._-]{3,30})$/', $input, $matches) === 1) {
            return $matches[1];
        }

        if (preg_match('~youtube\.com/@([A-Za-z0-9._-]{3,30})~i', $input, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }

    private static function extractCustomSlug(string $input): ?string
    {
        if (preg_match('~youtube\.com/(?:c|user)/([^/?#\s]+)~i', $input, $matches) === 1) {
            return urldecode($matches[1]);
        }

        return null;
    }

    public static function uploadsPlaylistId(string $channelId): string
    {
        return str_starts_with($channelId, 'UC') ? 'UU'.substr($channelId, 2) : $channelId;
    }

    private static function parseDate(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        try {
            return CarbonImmutable::parse($value)->timezone('Asia/Jakarta')->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    private static function cleanDescription(?string $value): ?string
    {
        $text = Str::squish((string) $value);

        return $text !== '' ? Str::limit($text, 300) : null;
    }
}
