<?php

namespace Database\Factories;

use App\Enums\PublicationStatus;
use App\Models\YoutubeChannel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<YoutubeChannel>
 */
class YoutubeChannelFactory extends Factory
{
    public function definition(): array
    {
        return [
            'channel_input' => 'https://www.youtube.com/@MasjidNurulHaqq',
            'channel_id' => 'UC1234567890abcdefghij',
            'channel_title' => 'Masjid Nurul Haqq Official',
            'uploads_playlist_id' => 'UU1234567890abcdefghij',
            'default_status' => PublicationStatus::Published,
            'max_videos' => 12,
            'skip_shorts' => true,
            'auto_sync' => true,
        ];
    }
}
