@extends('layouts.app')

@section('title', 'Galeri')
@section('description', 'Album foto, video kajian, dan artikel kegiatan Masjid Nurul Haqq.')

@php
    $setting = $siteContact->setting();
@endphp

@section('after-header')
    <x-prayer-led-bar
        :prayers="$prayers"
        :next-prayer="collect($prayers)->firstWhere('is_next', true)"
        :location="$prayerSchedule['location'] ?? null" />
@endsection

@section('content')
    <x-page-hero eyebrow="Galeri" title="Momen kebersamaan jamaah" description="Album foto, video kajian, dan artikel kegiatan Masjid Nurul Haqq." />

    <section id="album" class="section section-muted">
        <div class="site-container">
            <div data-reveal class="gallery-heading">
                <x-section-heading eyebrow="Galeri kegiatan" title="Dari ibadah hingga belajar mengaji" />
            </div>

            @if ($categories->isNotEmpty())
                <nav data-reveal class="filter-list" aria-label="Kategori galeri">
                    <a href="{{ route('galeri') }}#album" @class(['filter-chip', 'filter-chip-active' => $activeCategory === null])
                        @if ($activeCategory === null) aria-current="page" @endif>Semua</a>
                    @foreach ($categories as $category)
                        <a href="{{ route('galeri', ['kategori' => $category->slug]) }}#album"
                            @class(['filter-chip', 'filter-chip-active' => $activeCategory?->is($category)])
                            @if ($activeCategory?->is($category)) aria-current="page" @endif>{{ $category->name }}</a>
                    @endforeach
                </nav>
            @endif

            @if ($albums->isEmpty())
                <p class="gallery-empty">
                    @if ($activeCategory)
                        Belum ada album di kategori {{ $activeCategory->name }}. <a href="{{ route('galeri') }}#album">Lihat semua album</a>.
                    @else
                        Dokumentasi kegiatan sedang disiapkan pengurus. Silakan kembali lagi nanti.
                    @endif
                </p>
            @else
                <div class="gallery-grid" data-reveal-group>
                    @foreach ($albums as $album)
                        @php $cover = $album->cover(); @endphp
                        <article data-reveal class="gallery-card">
                            <a class="gallery-cover" href="{{ route('galeri.album', $album) }}">
                                @if ($cover)
                                    <img src="{{ $cover->url() }}" alt="" loading="lazy" decoding="async"
                                        @if ($cover->width) width="{{ $cover->width }}" height="{{ $cover->height }}" @endif>
                                @endif
                                @if ($album->date)
                                    <span>{{ $album->date->locale('id')->translatedFormat('j F Y') }}</span>
                                @endif
                                <span class="sr-only">Buka album {{ $album->title }}</span>
                            </a>
                            <div class="gallery-copy">
                                <p class="eyebrow">{{ $album->category?->name ?? 'Album foto' }} · {{ $album->photos_count }} foto</p>
                                <h3><a href="{{ route('galeri.album', $album) }}">{{ $album->title }}</a></h3>
                                @if ($album->description)
                                    <p>{{ \Illuminate\Support\Str::limit($album->description, 160) }}</p>
                                @endif
                                @if ($album->location)
                                    <small>{{ $album->location }}</small>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
                @if ($moreAlbumsUrl)
                    <x-load-more :url="$moreAlbumsUrl" label="album" />
                @endif
            @endif
        </div>
    </section>

    @if ($videos->isNotEmpty() || filled($setting?->youtube_url))
        <section id="video" class="section">
            <div class="site-container">
                <div data-reveal class="gallery-heading">
                    <x-section-heading eyebrow="Video kajian" title="Tonton kajian pilihan" />
                    @if (filled($setting?->youtube_url))
                        <a class="channel-card" href="{{ $setting->youtube_url }}" target="_blank" rel="noopener noreferrer">
                            <span class="channel-avatar">NH</span>
                            <span><strong>Nurul Haqq</strong><small>Kanal YouTube masjid</small></span>
                            <span class="tag">Kunjungi kanal</span>
                        </a>
                    @endif
                </div>
                @if ($videos->isEmpty())
                    <p class="gallery-empty">Video kajian belum tersedia di sini. Kunjungi kanal YouTube masjid untuk menonton kajian terbaru.</p>
                @else
                    <div class="card-grid card-grid-three" data-load-more-grid data-reveal-group>
                        @foreach ($videos as $video)
                            @include('pages.partials.video-card')
                        @endforeach
                    </div>
                    @if ($moreVideosUrl)
                        <x-load-more :url="$moreVideosUrl" label="video" />
                    @endif
                @endif
            </div>
        </section>
    @endif

    @if ($articles->isNotEmpty())
        <section id="artikel" @class(['section', 'section-muted' => $videos->isNotEmpty() || filled($setting?->youtube_url)])>
            <div class="site-container">
                <div data-reveal><x-section-heading eyebrow="Artikel kegiatan" title="Tulisan dari jamaah" /></div>
                <div class="card-grid card-grid-two" data-load-more-grid data-reveal-group>
                    @foreach ($articles as $article)
                        @include('pages.partials.article-card')
                    @endforeach
                </div>
                @if ($moreArticlesUrl)
                    <x-load-more :url="$moreArticlesUrl" label="artikel" />
                @endif
            </div>
        </section>
    @endif

    <section class="section">
        <div data-reveal class="site-container gallery-contact">
            <div><h2>Ingin mengetahui kegiatan masjid?</h2><p>Lihat jadwal kegiatan rutin atau hubungi pengurus untuk informasi dokumentasi yang tersedia.</p></div>
            <div class="button-row">
                <a class="button button-dark" href="{{ route('jadwal') }}">Lihat jadwal</a>
                <a class="button button-outline" href="{{ $siteContact->contactUrl() }}">Hubungi pengurus</a>
            </div>
        </div>
    </section>
    <x-donation-cta />
@endsection
