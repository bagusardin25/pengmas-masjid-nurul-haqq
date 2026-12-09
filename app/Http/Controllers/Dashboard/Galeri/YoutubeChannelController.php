<?php

namespace App\Http\Controllers\Dashboard\Galeri;

use App\Enums\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Dashboard\Concerns\IndonesianValidationMessages;
use App\Models\YoutubeChannel;
use App\Services\YoutubeChannelSync;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Pengaturan & sinkronisasi otomatis video dari channel YouTube di halaman Kelola Galeri.
 */
class YoutubeChannelController extends Controller
{
    use IndonesianValidationMessages;

    public function __construct(private readonly YoutubeChannelSync $syncer) {}

    public function update(Request $request): RedirectResponse
    {
        $validator = Validator::make(
            $request->all(),
            [
                'channel_input' => ['nullable', 'string', 'max:255'],
                'default_category_id' => ['nullable', 'integer', 'exists:gallery_categories,id'],
                'default_status' => ['required', Rule::enum(PublicationStatus::class)],
                'max_videos' => ['required', 'integer', 'min:1', 'max:50'],
                'skip_shorts' => ['boolean'],
                'auto_sync' => ['boolean'],
            ],
            $this->validationMessages(),
            [
                'channel_input' => 'channel YouTube',
                'default_category_id' => 'kategori bawaan',
                'default_status' => 'status video baru',
                'max_videos' => 'batas video terbaru',
                'skip_shorts' => 'pilihan lewati Shorts',
                'auto_sync' => 'sinkronisasi otomatis',
            ],
        );

        if ($validator->fails()) {
            throw (new ValidationException($validator))
                ->errorBag('youtube-channel')
                ->redirectTo(route('dashboard.galeri').'#video');
        }

        $data = $validator->validated();
        $input = trim((string) ($data['channel_input'] ?? ''));

        $channel = YoutubeChannel::current() ?? new YoutubeChannel;
        $inputChanged = $input !== (string) $channel->channel_input;

        $channel->fill([
            'channel_input' => $input !== '' ? $input : null,
            'default_category_id' => $data['default_category_id'] ?? null,
            'default_status' => $data['default_status'],
            'max_videos' => (int) $data['max_videos'],
            'skip_shorts' => $request->boolean('skip_shorts'),
            'auto_sync' => $request->boolean('auto_sync'),
        ]);

        if ($input === '') {
            $channel->fill([
                'channel_id' => null,
                'channel_title' => null,
                'uploads_playlist_id' => null,
                'last_sync_error' => null,
                'last_sync_summary' => null,
            ])->save();

            return redirect()->to(route('dashboard.galeri').'#video')
                ->with('status', 'Koneksi channel YouTube dihapus. Video yang sudah masuk tetap tersimpan.');
        }

        if ($inputChanged || blank($channel->channel_id)) {
            try {
                $resolved = $this->syncer->resolveChannel($input);
            } catch (RuntimeException $exception) {
                throw ValidationException::withMessages([
                    'channel_input' => $exception->getMessage(),
                ])->errorBag('youtube-channel')
                    ->redirectTo(route('dashboard.galeri').'#video');
            }

            $channel->fill([
                'channel_id' => $resolved['channel_id'],
                'channel_title' => $resolved['title'],
                'uploads_playlist_id' => $resolved['uploads_playlist_id'],
                'last_sync_error' => null,
            ]);
        }

        $channel->save();

        if ($request->boolean('sync_now')) {
            return $this->runSync($channel);
        }

        return redirect()->to(route('dashboard.galeri').'#video')
            ->with('status', 'Pengaturan channel YouTube disimpan.');
    }

    public function sync(): RedirectResponse
    {
        $channel = YoutubeChannel::current();

        if (! $channel?->isConfigured()) {
            return redirect()->to(route('dashboard.galeri').'#video')
                ->withErrors(['channel_input' => 'Isi tautan atau @handle channel YouTube terlebih dahulu.'], 'youtube-channel');
        }

        return $this->runSync($channel);
    }

    private function runSync(YoutubeChannel $channel): RedirectResponse
    {
        try {
            $result = $this->syncer->sync($channel);
        } catch (RuntimeException $exception) {
            return redirect()->to(route('dashboard.galeri').'#video')
                ->withErrors(['channel_input' => $exception->getMessage()], 'youtube-channel');
        }

        return redirect()->to(route('dashboard.galeri').'#video')
            ->with('status', 'Sinkronisasi channel selesai: '.$result['summary']);
    }
}
