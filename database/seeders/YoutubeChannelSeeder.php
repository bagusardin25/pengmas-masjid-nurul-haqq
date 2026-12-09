<?php

namespace Database\Seeders;

use App\Enums\PublicationStatus;
use App\Models\GalleryCategory;
use App\Models\YoutubeChannel;
use Illuminate\Database\Seeder;

/**
 * Pengaturan awal channel YouTube untuk sinkronisasi otomatis video kajian di Galeri.
 *
 * Hanya mengisi bila channel belum dikonfigurasi pengurus melalui dashboard,
 * sehingga aman dijalankan ulang tanpa menimpa pengaturan terbaru.
 */
class YoutubeChannelSeeder extends Seeder
{
    public function run(): void
    {
        $channel = YoutubeChannel::current() ?? new YoutubeChannel;

        if ($channel->isConfigured()) {
            return;
        }

        $defaultCategoryId = GalleryCategory::query()
            ->where('slug', 'kajian-pengajian')
            ->value('id');

        $channel->fill([
            'channel_input' => 'https://www.youtube.com/@ainurrofiqmuslimin',
            'channel_id' => 'UCmpEfs1gEezX1B4clJGDeRQ',
            'channel_title' => 'Ngeja Ngaji',
            'uploads_playlist_id' => 'UUmpEfs1gEezX1B4clJGDeRQ',
            'default_category_id' => $defaultCategoryId,
            'default_status' => PublicationStatus::Published,
            'max_videos' => 12,
            'skip_shorts' => true,
            'auto_sync' => true,
        ]);

        $channel->save();
    }
}
