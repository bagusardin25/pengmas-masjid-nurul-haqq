<?php

namespace App\Models;

use App\Models\Concerns\HasPublicationStatus;
use App\Models\Concerns\HasSortOrder;
use Database\Factories\GalleryVideoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GalleryVideo extends Model
{
    /** @use HasFactory<GalleryVideoFactory> */
    use HasFactory, HasPublicationStatus, HasSortOrder;

    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_CHANNEL = 'channel';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'youtube_url',
        'youtube_id',
        'title',
        'duration',
        'category_id',
        'description',
        'speaker',
        'date',
        'status',
        'source',
        'published_at',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (GalleryVideo $video): void {
            if (blank($video->youtube_url)) {
                return;
            }

            // ID yang diisi bersama URL dipertahankan; kalau hanya URL yang berubah, ID ikut URL.
            $urlChangedAlone = $video->isDirty('youtube_url') && $video->isClean('youtube_id');

            if (filled($video->youtube_id) && ! $urlChangedAlone) {
                return;
            }

            $youtubeId = self::parseYoutubeId($video->youtube_url);

            if ($youtubeId !== null) {
                $video->youtube_id = $youtubeId;
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(GalleryCategory::class, 'category_id');
    }

    public function thumbnailUrl(): string
    {
        return 'https://i.ytimg.com/vi/'.$this->youtube_id.'/hqdefault.jpg';
    }

    public function watchUrl(): string
    {
        return 'https://www.youtube.com/watch?v='.$this->youtube_id;
    }

    public function isFromChannel(): bool
    {
        return $this->source === self::SOURCE_CHANNEL;
    }

    /**
     * Video terbaru lebih dulu; video tanpa tanggal di akhir.
     */
    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByRaw('date is null')
            ->orderByDesc('date')
            ->orderBy('sort_order')
            ->orderByDesc('id');
    }

    public static function parseYoutubeId(string $url): ?string
    {
        $patterns = [
            '~youtu\.be/([A-Za-z0-9_-]{11})~',
            '~youtube\.com/(?:watch\?v=|shorts/|embed/)([A-Za-z0-9_-]{11})~',
            '~[?&]v=([A-Za-z0-9_-]{11})~',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $matches) === 1) {
                return $matches[1];
            }
        }

        return null;
    }
}
