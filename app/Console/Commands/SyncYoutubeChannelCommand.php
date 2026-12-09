<?php

namespace App\Console\Commands;

use App\Models\YoutubeChannel;
use App\Services\YoutubeChannelSync;
use Illuminate\Console\Command;
use RuntimeException;

class SyncYoutubeChannelCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'youtube:sync-channel {--force : Tetap jalankan walaupun sinkronisasi otomatis dimatikan}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sinkronkan video terbaru dari channel YouTube yang terhubung di Galeri.';

    public function handle(YoutubeChannelSync $syncer): int
    {
        $channel = YoutubeChannel::current();

        if (! $channel?->isConfigured()) {
            $this->info('Channel YouTube belum diatur. Tidak ada yang disinkronkan.');

            return self::SUCCESS;
        }

        if (! $channel->auto_sync && ! $this->option('force')) {
            $this->info('Sinkronisasi otomatis dimatikan di pengaturan dashboard.');

            return self::SUCCESS;
        }

        try {
            $result = $syncer->sync($channel);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Sinkronisasi selesai: '.$result['summary']);

        return self::SUCCESS;
    }
}
