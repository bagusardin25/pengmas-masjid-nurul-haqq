<?php

use App\Enums\PublicationStatus;
use App\Models\GalleryCategory;
use App\Models\GalleryVideo;
use App\Models\User;
use App\Models\YoutubeChannel;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->user = User::factory()->create();
    Http::preventStrayRequests();
});

test('guests cannot update or sync the youtube channel', function () {
    $this->put(route('dashboard.galeri.channel.update'), ['channel_input' => '@MasjidNurulHaqq'])
        ->assertRedirect(route('login'));
    $this->post(route('dashboard.galeri.channel.sync'))
        ->assertRedirect(route('login'));
});

test('admin can connect a youtube channel and sync videos via youtube data api without duplicating manual videos', function () {
    config()->set('services.youtube.key', 'test-api-key');
    $category = GalleryCategory::factory()->create(['name' => 'Kajian']);

    // Video yang sebelumnya sudah ditambah manual lewat URL: tidak boleh terduplikasi saat sinkronisasi.
    GalleryVideo::factory()->create([
        'youtube_id' => 'ExistingVid1',
        'youtube_url' => 'https://www.youtube.com/watch?v=ExistingVid1',
        'title' => 'Judul Manual yang Harus Tetap Utuh',
        'source' => GalleryVideo::SOURCE_MANUAL,
    ]);

    Http::fake([
        'https://www.googleapis.com/youtube/v3/channels*' => Http::response([
            'items' => [[
                'id' => 'UC1234567890abcdefghij',
                'snippet' => ['title' => 'Masjid Nurul Haqq Official'],
                'contentDetails' => [
                    'relatedPlaylists' => ['uploads' => 'UU1234567890abcdefghij'],
                ],
            ]],
        ]),
        'https://www.googleapis.com/youtube/v3/playlistItems*' => Http::response([
            'items' => [
                [
                    'contentDetails' => ['videoId' => 'NewKajian001', 'videoPublishedAt' => '2026-12-01T12:00:00Z'],
                    'snippet' => ['title' => 'Kajian Tafsir Surat Al-Mulk', 'description' => 'Kajian pekanan ba\'da maghrib.'],
                ],
                [
                    'contentDetails' => ['videoId' => 'ShortClip001', 'videoPublishedAt' => '2026-12-02T12:00:00Z'],
                    'snippet' => ['title' => 'Cuplikan Shorts 45 Detik', 'description' => 'Shorts.'],
                ],
                [
                    'contentDetails' => ['videoId' => 'UpcomingLiv1', 'videoPublishedAt' => '2026-12-05T12:00:00Z'],
                    'snippet' => ['title' => 'Live Besok Pagi', 'description' => 'Segera tayang.'],
                ],
                [
                    'contentDetails' => ['videoId' => 'ExistingVid1', 'videoPublishedAt' => '2026-11-28T12:00:00Z'],
                    'snippet' => ['title' => 'Judul Versi YouTube', 'description' => 'Sudah ada.'],
                ],
            ],
        ]),
        'https://www.googleapis.com/youtube/v3/videos*' => Http::response([
            'items' => [
                [
                    'id' => 'NewKajian001',
                    'contentDetails' => ['duration' => 'PT42M15S'],
                    'snippet' => ['liveBroadcastContent' => 'none'],
                ],
                [
                    'id' => 'ShortClip001',
                    'contentDetails' => ['duration' => 'PT45S'],
                    'snippet' => ['liveBroadcastContent' => 'none'],
                ],
                [
                    'id' => 'UpcomingLiv1',
                    'contentDetails' => ['duration' => 'P0D'],
                    'snippet' => ['liveBroadcastContent' => 'upcoming'],
                ],
                [
                    'id' => 'ExistingVid1',
                    'contentDetails' => ['duration' => 'PT20M00S'],
                    'snippet' => ['liveBroadcastContent' => 'none'],
                ],
            ],
        ]),
    ]);

    $this->actingAs($this->user)
        ->put(route('dashboard.galeri.channel.update'), [
            'channel_input' => 'https://www.youtube.com/@MasjidNurulHaqq',
            'default_category_id' => $category->id,
            'default_status' => PublicationStatus::Published->value,
            'max_videos' => 12,
            'skip_shorts' => '1',
            'auto_sync' => '1',
            'sync_now' => '1',
        ])
        ->assertRedirect(route('dashboard.galeri').'#video')
        ->assertSessionHas('status');

    $channel = YoutubeChannel::current();
    expect($channel)->not->toBeNull()
        ->and($channel->channel_id)->toBe('UC1234567890abcdefghij')
        ->and($channel->channel_title)->toBe('Masjid Nurul Haqq Official')
        ->and($channel->uploads_playlist_id)->toBe('UU1234567890abcdefghij')
        ->and($channel->last_synced_at)->not->toBeNull()
        ->and($channel->last_sync_error)->toBeNull();

    // Hanya 1 video baru yang masuk (Shorts & upcoming dilewati, ExistingVid1 tidak diduplikasi).
    expect(GalleryVideo::query()->count())->toBe(2);

    $imported = GalleryVideo::query()->where('youtube_id', 'NewKajian001')->firstOrFail();
    expect($imported->title)->toBe('Kajian Tafsir Surat Al-Mulk')
        ->and($imported->duration)->toBe('42:15')
        ->and($imported->category_id)->toBe($category->id)
        ->and($imported->status)->toBe(PublicationStatus::Published)
        ->and($imported->source)->toBe(GalleryVideo::SOURCE_CHANNEL);

    // Video manual tetap utuh.
    expect(GalleryVideo::query()->where('youtube_id', 'ExistingVid1')->firstOrFail()->title)
        ->toBe('Judul Manual yang Harus Tetap Utuh');
});

test('youtube channel sync falls back to official rss feed without api key', function () {
    config()->set('services.youtube.key', null);

    $rssXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns:media="http://search.yahoo.com/mrss/" xmlns="http://www.w3.org/2005/Atom">
    <title>Masjid Nurul Haqq RSS</title>
    <entry>
        <yt:videoId>RssVideo001</yt:videoId>
        <title>Kajian Ahad Subuh</title>
        <link rel="alternate" href="https://www.youtube.com/watch?v=RssVideo001"/>
        <published>2026-12-03T00:00:00+00:00</published>
        <media:group>
            <media:description>Kajian rutin di Masjid Nurul Haqq.</media:description>
        </media:group>
    </entry>
    <entry>
        <yt:videoId>RssShort001</yt:videoId>
        <title>Shorts Pengumuman</title>
        <link rel="alternate" href="https://www.youtube.com/shorts/RssShort001"/>
        <published>2026-12-04T00:00:00+00:00</published>
        <media:group>
            <media:description>Shorts.</media:description>
        </media:group>
    </entry>
</feed>
XML;

    Http::fake([
        'https://www.youtube.com/@MasjidNurulHaqq' => Http::response(
            '<html><head><meta property="og:title" content="Masjid Nurul Haqq RSS"></head><body>"externalId":"UC1234567890abcdefghij"</body></html>'
        ),
        'https://www.youtube.com/feeds/videos.xml*' => Http::response($rssXml, 200, ['Content-Type' => 'application/xml']),
    ]);

    $this->actingAs($this->user)
        ->put(route('dashboard.galeri.channel.update'), [
            'channel_input' => '@MasjidNurulHaqq',
            'default_status' => PublicationStatus::Draft->value,
            'max_videos' => 12,
            'skip_shorts' => '1',
            'auto_sync' => '1',
            'sync_now' => '1',
        ])
        ->assertRedirect(route('dashboard.galeri').'#video');

    expect(GalleryVideo::query()->count())->toBe(1);

    $video = GalleryVideo::query()->sole();
    expect($video->youtube_id)->toBe('RssVideo001')
        ->and($video->title)->toBe('Kajian Ahad Subuh')
        ->and($video->status)->toBe(PublicationStatus::Draft)
        ->and($video->source)->toBe(GalleryVideo::SOURCE_CHANNEL);
});

test('clearing the channel input disconnects without deleting existing videos', function () {
    YoutubeChannel::factory()->create();
    GalleryVideo::factory()->create(['title' => 'Video tetap aman', 'source' => GalleryVideo::SOURCE_CHANNEL]);

    $this->actingAs($this->user)
        ->put(route('dashboard.galeri.channel.update'), [
            'channel_input' => '',
            'default_status' => PublicationStatus::Published->value,
            'max_videos' => 12,
            'skip_shorts' => '1',
            'auto_sync' => '0',
        ])
        ->assertRedirect(route('dashboard.galeri').'#video');

    expect(YoutubeChannel::current()->isConfigured())->toBeFalse()
        ->and(GalleryVideo::query()->where('title', 'Video tetap aman')->exists())->toBeTrue();
});

test('artisan youtube:sync-channel command respects auto_sync unless forced', function () {
    config()->set('services.youtube.key', null);

    YoutubeChannel::factory()->create([
        'auto_sync' => false,
    ]);

    $this->artisan('youtube:sync-channel')
        ->expectsOutputToContain('dimatikan')
        ->assertSuccessful();

    $rssXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns:media="http://search.yahoo.com/mrss/" xmlns="http://www.w3.org/2005/Atom">
    <title>Masjid Nurul Haqq Official</title>
    <entry>
        <yt:videoId>CronVideo01</yt:videoId>
        <title>Kajian Malam Jumat</title>
        <link rel="alternate" href="https://www.youtube.com/watch?v=CronVideo01"/>
        <published>2026-12-07T12:00:00+00:00</published>
        <media:group><media:description>Kajian malam Jumat.</media:description></media:group>
    </entry>
</feed>
XML;

    Http::fake([
        'https://www.youtube.com/feeds/videos.xml*' => Http::response($rssXml, 200),
    ]);

    $this->artisan('youtube:sync-channel --force')
        ->expectsOutputToContain('1 video baru ditambahkan')
        ->assertSuccessful();

    expect(GalleryVideo::query()->where('youtube_id', 'CronVideo01')->exists())->toBeTrue();
});
