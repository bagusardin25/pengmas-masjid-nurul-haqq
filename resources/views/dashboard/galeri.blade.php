@extends('layouts.dashboard')

@section('title', 'Galeri & Media')
@section('breadcrumb', 'Galeri & Media')

@php
    use App\Enums\PublicationStatus;

    $statusOptions = collect($statuses)->mapWithKeys(fn ($status) => [$status->value => $status->label()])->all();
    $categoryOptions = ['' => 'Tanpa kategori'] + $categories->pluck('name', 'id')->all();
    $limitOptions = collect($youtubeLimits)->mapWithKeys(fn ($limit) => [$limit => $limit.' video terbaru'])->all();
    $channelBag = $errors->getBag('youtube-channel');
    $videoNewBag = $errors->getBag('video-new');
    $skipShortsChecked = $channelBag->any() ? (bool) old('skip_shorts') : ($youtubeChannel?->skip_shorts ?? true);
    $autoSyncChecked = $channelBag->any() ? (bool) old('auto_sync') : ($youtubeChannel?->auto_sync ?? true);
    $defaultVideoMode = $videoNewBag->any() ? 'single' : 'channel';
    $channelAdvancedOpen = $channelBag->hasAny(['max_videos', 'default_category_id', 'default_status']);
    $singleAdvancedOpen = $videoNewBag->hasAny(['title', 'date', 'duration', 'status', 'description']);
    $currentChannelCategoryName = $categoryOptions[$youtubeChannel?->default_category_id ?? ''] ?? 'Tanpa kategori';
    $currentChannelStatusLabel = $youtubeChannel?->default_status?->label() ?? 'Terbit';

    $perPage = 5;

    // Item yang gagal divalidasi harus terlihat walaupun berada di luar 5 item pertama.
    $minShown = fn ($items, string $prefix) => $items->values()
        ->filter(fn ($item) => $errors->getBag($prefix.'-'.$item->id)->any())
        ->keys()
        ->map(fn ($index) => $index + 1)
        ->max() ?? 0;

    $sections = [
        'album' => 'Album foto',
        'video' => 'Video kajian',
        'artikel' => 'Artikel',
        'kategori' => 'Kategori',
    ];
@endphp

@section('content')
    <div class="dash-page">
        <header class="dash-page-header">
            <div>
                <p class="dash-eyebrow">Kelola situs</p>
                <h1>Galeri &amp; Media</h1>
                <p>Album foto kegiatan, video kajian dari YouTube, dan artikel jamaah di halaman Galeri. Hanya konten berstatus Terbit yang tampil di situs.</p>
            </div>
            <x-dashboard.page-link :href="route('galeri')" />
        </header>

        <x-dashboard.status-toast />

        <nav class="dash-section-nav" aria-label="Bagian halaman Galeri">
            @foreach ($sections as $anchor => $sectionLabel)
                <a href="#{{ $anchor }}">{{ $sectionLabel }}</a>
            @endforeach
        </nav>

        {{-- Album foto --}}
        <section id="album" class="dash-panel" aria-labelledby="album-title">
            <header class="dash-panel-header">
                <h2 id="album-title">Album foto</h2>
                <p>Satu album untuk satu kegiatan. Buat albumnya dulu, lalu unggah foto-fotonya di halaman album. Album tanpa foto tidak tampil di situs.</p>
            </header>

            @if ($albums->isEmpty())
                <p class="dash-empty">Belum ada album. Buat album pertama lewat form di bawah.</p>
            @else
                <div x-data="loadMore({ key: 'galeri-album', total: {{ $albums->count() }}, step: {{ $perPage }}, min: {{ $minShown($albums, 'album') }} })">
                <ul class="dash-album-grid">
                    @foreach ($albums as $album)
                        @php $cover = $album->cover(); @endphp
                        <li @class(['dash-album-card', 'is-hidden' => $album->status === PublicationStatus::Draft])
                            x-show="isShown({{ $loop->index }})" @if ($loop->index >= $perPage) x-cloak @endif>
                            <a class="dash-album-link" href="{{ route('dashboard.galeri.albums.edit', $album) }}">
                                <span class="dash-album-cover">
                                    @if ($cover)
                                        <img src="{{ $cover->url() }}" alt="" loading="lazy">
                                    @else
                                        <span>Belum ada foto</span>
                                    @endif
                                    <span class="dash-album-count">{{ $album->photos_count }} foto</span>
                                </span>
                                <span class="dash-album-copy">
                                    <span @class(['dash-status', 'dash-status-draft' => $album->status === PublicationStatus::Draft])>{{ $album->status->label() }}</span>
                                    <strong>{{ $album->title }}</strong>
                                    <small>
                                        {{ $album->category?->name ?? 'Tanpa kategori' }}
                                        @if ($album->date) · {{ $album->date->locale('id')->translatedFormat('j M Y') }} @endif
                                    </small>
                                    <span class="dash-album-action">Kelola album &amp; foto →</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                <x-dashboard.load-more-button label="album" />
                </div>
            @endif

            <form method="POST" action="{{ route('dashboard.galeri.albums.store') }}" class="dash-add">
                @csrf
                <h3>Buat album foto baru</h3>
                <p class="dash-add-lead">Buat nama albumnya dulu di sini, setelah itu langsung diarahkan ke halaman unggah foto.</p>
                <div class="dash-item-form dash-grid-two">
                    <x-dashboard.field bag="album-new" name="title" label="Judul album kegiatan" placeholder="Contoh: Peringatan Maulid Nabi 1448 H" required class="dash-span-full" />
                    <x-dashboard.field bag="album-new" name="category_id" label="Kategori" type="select" :options="$categoryOptions" />
                    <x-dashboard.field bag="album-new" name="date" label="Tanggal kegiatan" type="date" />
                    <details class="dash-advanced dash-span-full" @if ($errors->getBag('album-new')->hasAny(['status', 'location', 'description'])) open @endif>
                        <summary class="dash-advanced-summary">
                            <span>Lokasi, keterangan, &amp; status (opsional)</span>
                            <span class="dash-advanced-preview">Langsung Terbit</span>
                        </summary>
                        <div class="dash-advanced-body dash-grid-two">
                            <x-dashboard.field bag="album-new" name="location" label="Lokasi" placeholder="Contoh: Ruang utama masjid" />
                            <x-dashboard.field bag="album-new" name="status" label="Status" type="select" :options="$statusOptions" value="published" required />
                            <x-dashboard.field bag="album-new" name="description" label="Keterangan singkat" type="textarea" rows="2" class="dash-span-full" />
                        </div>
                    </details>
                    <x-dashboard.item-actions submit-label="Buat Album Lalu Unggah Foto" class="dash-actions-row" />
                </div>
            </form>
        </section>

        {{-- Video kajian --}}
        <section id="video" class="dash-panel" aria-labelledby="video-title">
            <header class="dash-panel-header">
                <h2 id="video-title">Video kajian</h2>
                <p>Daftar video kajian dari YouTube yang tampil di halaman Galeri. Video terbaru tampil paling atas.</p>
            </header>

            <div class="dash-list-heading">
                <h3>Daftar video tersimpan</h3>
                <span class="dash-count-pill">{{ $videos->count() }} video</span>
            </div>

            <div class="dash-list" x-data="loadMore({ key: 'galeri-video', total: {{ $videos->count() }}, step: {{ $perPage }}, min: {{ $minShown($videos, 'video') }} })">
                @forelse ($videos as $video)
                    @php
                        $bag = 'video-'.$video->id;
                        $label = 'video “'.$video->title.'”';
                    @endphp
                    <div @class(['dash-item', 'is-hidden' => $video->status === PublicationStatus::Draft])
                        x-show="isShown({{ $loop->index }})" @if ($loop->index >= $perPage) x-cloak @endif>
                        <form method="POST" action="{{ route('dashboard.galeri.videos.update', $video) }}" class="dash-item-form dash-grid-video"
                            x-data="youtubeAutofill(@js(route('dashboard.galeri.videos.lookup')))" @change="lookup($event)">
                            @csrf
                            @method('PUT')
                            <div class="dash-video-thumb-col">
                                <a class="dash-photo-thumb dash-video-thumb" href="{{ $video->watchUrl() }}" target="_blank" rel="noopener" aria-label="Tonton {{ $video->title }} di YouTube">
                                    <img src="{{ $video->thumbnailUrl() }}" alt="" loading="lazy">
                                </a>
                                @if ($video->isFromChannel())
                                    <span class="dash-badge dash-badge-auto">Dari channel</span>
                                @endif
                            </div>
                            <div class="dash-item-form dash-grid-six">
                                <x-dashboard.field :bag="$bag" name="title" label="Judul video" :value="$video->title" class="dash-span-3"
                                    hint="Kosongkan untuk memakai judul dari YouTube." />
                                <x-dashboard.field :bag="$bag" name="youtube_url" label="Tautan YouTube" type="url" :value="$video->youtube_url" required class="dash-span-3" />
                                <x-dashboard.field :bag="$bag" name="category_id" label="Kategori" type="select" :options="$categoryOptions" :value="$video->category_id" />
                                <x-dashboard.field :bag="$bag" name="speaker" label="Pemateri" :value="$video->speaker" class="dash-span-2" />
                                <x-dashboard.field :bag="$bag" name="date" label="Tanggal" type="date" :value="$video->date?->toDateString()" />
                                <x-dashboard.field :bag="$bag" name="duration" label="Durasi" :value="$video->duration" placeholder="24:18" />
                                <x-dashboard.field :bag="$bag" name="status" label="Status" type="select" :options="$statusOptions" :value="$video->status->value" required />
                                <x-dashboard.field :bag="$bag" name="description" label="Keterangan" type="textarea" rows="1" :value="$video->description" class="dash-span-full" />
                                <x-dashboard.item-actions :delete-form="'hapus-'.$bag" :label="$label" class="dash-actions-row" />
                            </div>
                        </form>
                        <x-dashboard.delete-form :id="'hapus-'.$bag" :action="route('dashboard.galeri.videos.destroy', $video)" :label="$label" />
                    </div>
                @empty
                    <p class="dash-empty">Belum ada video. Hubungkan channel YouTube atau tambahkan 1 video lewat pilihan di bawah.</p>
                @endforelse
                <x-dashboard.load-more-button label="video" />
            </div>

            {{-- Kotak terpadu tambah & sinkronisasi video YouTube (ramah untuk pengurus senior) --}}
            <div class="dash-video-hub" x-data="{ mode: '{{ $defaultVideoMode }}' }">
                <div class="dash-video-modes" role="tablist" aria-label="Pilih cara menambah video YouTube">
                    <button type="button" role="tab" id="tab-video-channel" aria-controls="panel-video-channel"
                        :aria-selected="(mode === 'channel').toString()"
                        :class="['dash-video-mode', mode === 'channel' && 'is-active']"
                        @click="mode = 'channel'">
                        <span class="dash-video-mode-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="2.5" y="5" width="19" height="14" rx="3" />
                                <path d="M10 9.5l5 2.5-5 2.5v-5z" fill="currentColor" stroke="none" />
                            </svg>
                        </span>
                        <span class="dash-video-mode-body">
                            <span class="dash-video-mode-title">
                                Dari Channel YouTube
                                @if ($youtubeChannel?->isConfigured())
                                    <span class="dash-mode-pill">Terhubung</span>
                                @else
                                    <span class="dash-mode-pill dash-mode-pill-muted">Otomatis</span>
                                @endif
                            </span>
                            <span class="dash-video-mode-desc">Tarik video terbaru dari channel YouTube masjid secara otomatis.</span>
                        </span>
                        <span class="dash-video-mode-radio" aria-hidden="true"></span>
                    </button>

                    <button type="button" role="tab" id="tab-video-single" aria-controls="panel-video-single"
                        :aria-selected="(mode === 'single').toString()"
                        :class="['dash-video-mode', mode === 'single' && 'is-active']"
                        @click="mode = 'single'">
                        <span class="dash-video-mode-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="9" />
                                <path d="M12 8v8M8 12h8" />
                            </svg>
                        </span>
                        <span class="dash-video-mode-body">
                            <span class="dash-video-mode-title">Tambah 1 Video Saja</span>
                            <span class="dash-video-mode-desc">Tempel link 1 video YouTube (misal ceramah dari channel lain).</span>
                        </span>
                        <span class="dash-video-mode-radio" aria-hidden="true"></span>
                    </button>
                </div>

                {{-- Mode 1: Dari Channel YouTube --}}
                <div id="panel-video-channel" role="tabpanel" aria-labelledby="tab-video-channel"
                    class="dash-video-hub-body" x-show="mode === 'channel'" @if ($defaultVideoMode !== 'channel') x-cloak @endif>

                    @if ($youtubeChannel?->isConfigured())
                        <div class="dash-channel-card">
                            <div class="dash-channel-card-info">
                                <div class="dash-channel-card-top">
                                    <span class="dash-status">Channel terhubung</span>
                                    @if ($youtubeChannel->last_synced_at)
                                        <span class="dash-channel-time">Diperbarui {{ $youtubeChannel->last_synced_at->timezone('Asia/Jakarta')->locale('id')->diffForHumans() }}</span>
                                    @endif
                                </div>
                                <p class="dash-channel-name">
                                    @if ($youtubeChannel->channelUrl())
                                        <a href="{{ $youtubeChannel->channelUrl() }}" target="_blank" rel="noopener">
                                            {{ $youtubeChannel->channel_title ?: $youtubeChannel->channel_input }}
                                            <span aria-hidden="true">↗</span>
                                        </a>
                                    @else
                                        {{ $youtubeChannel->channel_title ?: $youtubeChannel->channel_input }}
                                    @endif
                                </p>
                                @if ($youtubeChannel->last_sync_error)
                                    <p class="dash-error dash-channel-note">Gagal mengambil video: {{ $youtubeChannel->last_sync_error }}</p>
                                @elseif ($youtubeChannel->last_sync_summary)
                                    <p class="dash-channel-note">{{ $youtubeChannel->last_sync_summary }}</p>
                                @else
                                    <p class="dash-channel-note">Klik tombol di samping untuk mengambil video terbaru dari channel ini.</p>
                                @endif
                            </div>

                            <form method="POST" action="{{ route('dashboard.galeri.channel.sync') }}" class="dash-channel-quick-sync">
                                @csrf
                                <button type="submit" class="dash-button dash-button-primary dash-button-lg">Ambil Video Terbaru</button>
                            </form>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('dashboard.galeri.channel.update') }}" class="dash-item-form dash-channel-form">
                        @csrf
                        @method('PUT')

                        <x-dashboard.field bag="youtube-channel" name="channel_input"
                            :label="$youtubeChannel?->isConfigured() ? 'Ganti link atau nama channel YouTube' : 'Link atau nama channel YouTube'"
                            :value="$youtubeChannel?->channel_input"
                            :show-optional="false"
                            placeholder="Contoh: https://www.youtube.com/@namachannel"
                            :hint="$youtubeChannel?->isConfigured() ? 'Biarkan bila masih memakai channel yang sama. Kosongkan lalu simpan jika ingin memutus channel.' : 'Tempel link channel YouTube masjid atau ketik nama channel-nya, lalu tekan tombol Simpan & Ambil Video.'" />

                        <details class="dash-advanced" @if ($channelAdvancedOpen) open @endif>
                            <summary class="dash-advanced-summary">
                                <span>Pengaturan tambahan</span>
                                <span class="dash-advanced-preview">
                                    {{ $youtubeChannel?->max_videos ?? 12 }} video · {{ $currentChannelCategoryName }} · {{ $currentChannelStatusLabel }}
                                </span>
                            </summary>
                            <div class="dash-advanced-body dash-grid-six">
                                <x-dashboard.field bag="youtube-channel" name="max_videos" label="Jumlah video terbaru" type="select"
                                    :options="$limitOptions" :value="$youtubeChannel?->max_videos ?? 12" required class="dash-span-2" />
                                <x-dashboard.field bag="youtube-channel" name="default_category_id" label="Kategori otomatis" type="select"
                                    :options="$categoryOptions" :value="$youtubeChannel?->default_category_id" class="dash-span-2" />
                                <x-dashboard.field bag="youtube-channel" name="default_status" label="Status video baru" type="select"
                                    :options="$statusOptions" :value="$youtubeChannel?->default_status?->value ?? 'published'" required class="dash-span-2" />

                                <div class="dash-channel-toggles dash-span-full">
                                    <label class="dash-inline-check">
                                        <input type="hidden" name="skip_shorts" value="0">
                                        <input type="checkbox" name="skip_shorts" value="1" @checked($skipShortsChecked)>
                                        Lewati video pendek (YouTube Shorts di bawah 1 menit)
                                    </label>
                                    <label class="dash-inline-check">
                                        <input type="hidden" name="auto_sync" value="0">
                                        <input type="checkbox" name="auto_sync" value="1" @checked($autoSyncChecked)>
                                        Perbarui video otomatis secara berkala
                                    </label>
                                </div>
                            </div>
                        </details>

                        <div class="dash-video-hub-actions">
                            <button type="submit" name="sync_now" value="1" class="dash-button dash-button-primary dash-button-lg">
                                Simpan &amp; Ambil Video
                            </button>
                            <button type="submit" class="dash-button dash-button-ghost">Simpan pengaturan saja</button>
                        </div>
                    </form>
                </div>

                {{-- Mode 2: Tambah 1 Video Saja --}}
                <div id="panel-video-single" role="tabpanel" aria-labelledby="tab-video-single"
                    class="dash-video-hub-body" x-show="mode === 'single'" @if ($defaultVideoMode !== 'single') x-cloak @endif>
                    <form method="POST" action="{{ route('dashboard.galeri.videos.store') }}" class="dash-item-form dash-grid-six"
                        x-data="youtubeAutofill(@js(route('dashboard.galeri.videos.lookup')))" @change="lookup($event)">
                        @csrf

                        <x-dashboard.field bag="video-new" name="youtube_url" label="Link video YouTube" type="url"
                            placeholder="Tempel link video di sini, contoh: https://youtu.be/..." required class="dash-span-full"
                            hint="Buka video di YouTube → tekan Bagikan → pilih Salin, lalu tempel di sini. Judul &amp; durasi akan terisi otomatis." />

                        <p class="dash-autofill-banner dash-span-full" x-show="status" x-text="status" role="status" x-cloak></p>

                        <x-dashboard.field bag="video-new" name="category_id" label="Kategori" type="select"
                            :options="$categoryOptions" class="dash-span-3" />
                        <x-dashboard.field bag="video-new" name="speaker" label="Nama pemateri / ustadz"
                            placeholder="Contoh: Ust. Ahmad" class="dash-span-3" />

                        <details class="dash-advanced dash-span-full" @if ($singleAdvancedOpen) open @endif>
                            <summary class="dash-advanced-summary">
                                <span>Ubah judul, tanggal, atau keterangan (opsional)</span>
                                <span class="dash-advanced-preview">Boleh dilewati · judul &amp; durasi terisi otomatis</span>
                            </summary>
                            <div class="dash-advanced-body dash-grid-six">
                                <x-dashboard.field bag="video-new" name="title" label="Judul video"
                                    placeholder="Otomatis dari YouTube" class="dash-span-full" />
                                <x-dashboard.field bag="video-new" name="date" label="Tanggal" type="date" class="dash-span-2" />
                                <x-dashboard.field bag="video-new" name="duration" label="Durasi" placeholder="Otomatis" class="dash-span-2" />
                                <x-dashboard.field bag="video-new" name="status" label="Status" type="select"
                                    :options="$statusOptions" value="published" required class="dash-span-2" />
                                <x-dashboard.field bag="video-new" name="description" label="Keterangan singkat"
                                    type="textarea" rows="2" class="dash-span-full" />
                            </div>
                        </details>

                        <div class="dash-video-hub-actions dash-span-full">
                            <button type="submit" class="dash-button dash-button-primary dash-button-lg" :disabled="busy">
                                Tambah Video
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </section>

        {{-- Artikel --}}
        <section id="artikel" class="dash-panel" aria-labelledby="artikel-title">
            <header class="dash-panel-header">
                <h2 id="artikel-title">Artikel</h2>
                <p>Tulisan kegiatan atau kajian dari pengurus dan jamaah. Pisahkan paragraf dengan satu baris kosong. Tanggal terbit yang dikosongkan diisi otomatis saat artikel diterbitkan.</p>
            </header>

            <div class="dash-list" x-data="loadMore({ key: 'galeri-artikel', total: {{ $articles->count() }}, step: {{ $perPage }}, min: {{ $minShown($articles, 'article') }} })">
                @forelse ($articles as $article)
                    @php
                        $bag = 'article-'.$article->id;
                        $label = 'artikel “'.$article->title.'”';
                        $removeCoverChecked = $errors->getBag($bag)->any() && old('remove_cover_image');
                    @endphp
                    <div @class(['dash-item', 'is-hidden' => $article->status === PublicationStatus::Draft])
                        x-show="isShown({{ $loop->index }})" @if ($loop->index >= $perPage) x-cloak @endif>
                        <form method="POST" action="{{ route('dashboard.galeri.articles.update', $article) }}" enctype="multipart/form-data"
                            class="dash-item-form dash-grid-six" x-data="photoUpload()">
                            @csrf
                            @method('PUT')
                            <x-dashboard.field :bag="$bag" name="title" label="Judul artikel" :value="$article->title" required class="dash-span-3" />
                            <x-dashboard.field :bag="$bag" name="author" label="Penulis" :value="$article->author" class="dash-span-2" />
                            <x-dashboard.field :bag="$bag" name="category" label="Kategori" :value="$article->category" placeholder="Kajian" />
                            <div class="dash-field">
                                <span class="dash-check-label">Sampul saat ini</span>
                                @if ($article->coverImage)
                                    <a class="dash-photo-thumb" href="{{ $article->coverImage->url() }}" target="_blank" rel="noopener">
                                        <img src="{{ $article->coverImage->url() }}" alt="Sampul {{ $article->title }}" loading="lazy">
                                    </a>
                                    <label class="dash-inline-check">
                                        <input type="hidden" name="remove_cover_image" value="0">
                                        <input type="checkbox" name="remove_cover_image" value="1" @checked($removeCoverChecked)>
                                        Hapus sampul
                                    </label>
                                @else
                                    <span class="dash-hint">Belum ada sampul.</span>
                                @endif
                            </div>
                            <x-dashboard.photo-field :bag="$bag" name="cover_image" :label="$article->coverImage ? 'Ganti sampul' : 'Foto sampul'" class="dash-span-3" />
                            <x-dashboard.field :bag="$bag" name="published_at" label="Tanggal terbit" type="date" :value="$article->published_at?->toDateString()" />
                            <x-dashboard.field :bag="$bag" name="status" label="Status" type="select" :options="$statusOptions" :value="$article->status->value" required />
                            <x-dashboard.field :bag="$bag" name="excerpt" label="Ringkasan" type="textarea" rows="2" :value="$article->excerpt" class="dash-span-full"
                                hint="Tampil di kartu artikel. Bila kosong, diambil dari awal isi artikel." />
                            <x-dashboard.field :bag="$bag" name="body" label="Isi artikel" type="textarea" rows="8" :value="$article->body" required class="dash-span-full" />
                            <div class="dash-item-actions dash-actions-row">
                                @if ($article->status === PublicationStatus::Published)
                                    <a class="dash-button dash-button-ghost" href="{{ route('galeri.artikel', $article) }}" target="_blank" rel="noopener">Lihat artikel</a>
                                @endif
                                <button type="submit" class="dash-button dash-button-primary" :disabled="busy">Simpan</button>
                                <button type="submit" form="hapus-{{ $bag }}" class="dash-button dash-button-danger" aria-label="Hapus {{ $label }}">Hapus</button>
                            </div>
                        </form>
                        <x-dashboard.delete-form :id="'hapus-'.$bag" :action="route('dashboard.galeri.articles.destroy', $article)" :label="$label" />
                    </div>
                @empty
                    <p class="dash-empty">Belum ada artikel. Tulis artikel pertama lewat form di bawah.</p>
                @endforelse
                <x-dashboard.load-more-button label="artikel" />
            </div>

            <form method="POST" action="{{ route('dashboard.galeri.articles.store') }}" enctype="multipart/form-data" class="dash-add" x-data="photoUpload()">
                @csrf
                <h3>Tulis artikel baru</h3>
                <div class="dash-item-form dash-grid-two">
                    <x-dashboard.field bag="article-new" name="title" label="Judul artikel" placeholder="Contoh: Kajian Adab Menuntut Ilmu" required class="dash-span-full" />
                    <x-dashboard.field bag="article-new" name="author" label="Nama penulis" placeholder="Contoh: Takmir Masjid Nurul Haqq" />
                    <x-dashboard.field bag="article-new" name="status" label="Status terbit" type="select" :options="$statusOptions" value="draft" required />
                    <x-dashboard.photo-field bag="article-new" name="cover_image" label="Foto sampul" class="dash-span-full" />
                    <x-dashboard.field bag="article-new" name="body" label="Isi artikel" type="textarea" rows="8" required class="dash-span-full"
                        hint="Pisahkan paragraf dengan menekan Enter 2 kali." />
                    <details class="dash-advanced dash-span-full" @if ($errors->getBag('article-new')->hasAny(['category', 'published_at', 'excerpt'])) open @endif>
                        <summary class="dash-advanced-summary">
                            <span>Kategori, tanggal, &amp; ringkasan (opsional)</span>
                            <span class="dash-advanced-preview">Boleh dilewati</span>
                        </summary>
                        <div class="dash-advanced-body dash-grid-two">
                            <x-dashboard.field bag="article-new" name="category" label="Kategori" placeholder="Contoh: Kegiatan" />
                            <x-dashboard.field bag="article-new" name="published_at" label="Tanggal terbit" type="date" />
                            <x-dashboard.field bag="article-new" name="excerpt" label="Ringkasan singkat" type="textarea" rows="2" class="dash-span-full"
                                hint="Bila dikosongkan, otomatis diambil dari awal isi artikel." />
                        </div>
                    </details>
                    <div class="dash-item-actions dash-actions-row">
                        <button type="submit" class="dash-button dash-button-primary dash-button-lg" :disabled="busy">Simpan Artikel</button>
                    </div>
                </div>
            </form>
        </section>

        {{-- Kategori --}}
        <section id="kategori" class="dash-panel" aria-labelledby="kategori-title">
            <header class="dash-panel-header">
                <h2 id="kategori-title">Kategori</h2>
                <p>Kategori album dan video, tampil sebagai pilihan filter di halaman Galeri. Kategori yang belum punya konten terbit tidak ditampilkan.</p>
            </header>

            <div class="dash-list-heading">
                <h3>Daftar kategori</h3>
                <span class="dash-count-pill">{{ $categories->count() }} kategori</span>
            </div>

            <div class="dash-list">
                @forelse ($categories as $category)
                    @php $bag = 'category-'.$category->id; @endphp
                    <div class="dash-item">
                        <form method="POST" action="{{ route('dashboard.galeri.categories.update', $category) }}" class="dash-item-form dash-grid-faq">
                            @csrf
                            @method('PUT')
                            <x-dashboard.field :bag="$bag" name="name" label="Nama kategori" :value="$category->name" required
                                :hint="$category->albums_count.' album · '.$category->videos_count.' video'" />
                            <x-dashboard.field :bag="$bag" name="sort_order" label="Urutan" type="number" :value="$category->sort_order" :show-optional="false" />
                            <x-dashboard.item-actions :delete-form="'hapus-'.$bag" :label="'kategori “'.$category->name.'”'" />
                        </form>
                        <x-dashboard.delete-form :id="'hapus-'.$bag" :action="route('dashboard.galeri.categories.destroy', $category)"
                            :label="'kategori “'.$category->name.'” (album dan videonya tetap ada, menjadi tanpa kategori)'" />
                    </div>
                @empty
                    <p class="dash-empty">Belum ada kategori. Tambahkan lewat kotak hijau di bawah.</p>
                @endforelse
            </div>

            <form method="POST" action="{{ route('dashboard.galeri.categories.store') }}" class="dash-add">
                @csrf
                <h3>Tambah kategori baru</h3>
                <div class="dash-item-form">
                    <x-dashboard.field bag="category-new" name="name" label="Nama kategori" placeholder="Contoh: Hari besar Islam" required />
                    <details class="dash-advanced" @if ($errors->getBag('category-new')->has('sort_order')) open @endif>
                        <summary class="dash-advanced-summary">
                            <span>Atur urutan tampilan (opsional)</span>
                            <span class="dash-advanced-preview">Otomatis di urutan terakhir</span>
                        </summary>
                        <div class="dash-advanced-body">
                            <x-dashboard.field bag="category-new" name="sort_order" label="Nomor urutan" type="number" placeholder="Kosongkan untuk otomatis" :show-optional="false" />
                        </div>
                    </details>
                    <x-dashboard.item-actions submit-label="Tambah Kategori" class="dash-actions-row" />
                </div>
            </form>
        </section>
    </div>
@endsection
