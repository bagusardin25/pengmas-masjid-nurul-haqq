<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Models\Concerns\HasSingleRow;
use Database\Factories\YoutubeChannelFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class YoutubeChannel extends Model
{
    /** @use HasFactory<YoutubeChannelFactory> */
    use HasFactory, HasSingleRow;

    /** Pilihan jumlah video terbaru yang bisa disinkronkan di dashboard. */
    public const LIMIT_OPTIONS = [6, 12, 24, 36, 50];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'channel_input',
        'channel_id',
        'channel_title',
        'uploads_playlist_id',
        'default_category_id',
        'default_status',
        'max_videos',
        'skip_shorts',
        'auto_sync',
        'last_synced_at',
        'last_sync_summary',
        'last_sync_error',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_status' => PublicationStatus::class,
            'max_videos' => 'integer',
            'skip_shorts' => 'boolean',
            'auto_sync' => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }

    public function defaultCategory(): BelongsTo
    {
        return $this->belongsTo(GalleryCategory::class, 'default_category_id');
    }

    public function isConfigured(): bool
    {
        return filled($this->channel_input);
    }

    public function channelUrl(): ?string
    {
        if (filled($this->channel_id)) {
            return 'https://www.youtube.com/channel/'.$this->channel_id;
        }

        if (filled($this->channel_input) && str_starts_with($this->channel_input, 'http')) {
            return $this->channel_input;
        }

        return null;
    }
}
