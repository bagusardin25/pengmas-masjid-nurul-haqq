@extends('layouts.app')

@section('title', 'Program TPQ')
@section('description',
    'Program Taman Pendidikan Al-Qur’an (TPQ) Nurul Haqq dengan metode Tartil di Masjid Nurul
    Haqq.')

    @php
        $registrationUrl = $tpq?->registrationUrl();
        $whatsappUrl = $tpq?->whatsappUrl();
        $hasDetails = filled($tpq?->info_age_range) || $schedules->isNotEmpty() || filled($tpq?->info_fee);
    @endphp

@section('after-header')
    <x-prayer-led-bar :prayers="$prayers" :next-prayer="collect($prayers)->firstWhere('is_next', true)" :location="$prayerSchedule['location'] ?? null" />
@endsection

@section('content')
    <x-page-hero eyebrow="Program TPQ" :title="$tpq?->hero_title ?? 'Program TPQ'" :description="$tpq?->hero_description" :action-url="$registrationUrl" action-label="Daftar TPQ" />

    @if ($pillars->isNotEmpty())
        <section class="section">
            <div class="site-container">
                <div data-reveal><x-section-heading eyebrow="Program unggulan"
                        title="Belajar Mengaji membentuk Akhlakul Kharimah" /></div>
                <div class="card-grid card-grid-two" data-reveal-group>
                    @foreach ($pillars as $pillar)
                        <article data-reveal class="info-card"><span class="card-icon"
                                aria-hidden="true">{{ $pillar->icon?->glyph() ?? '✓' }}</span>
                            <h3>{{ $pillar->title }}</h3>
                            @if ($pillar->description)
                                <p>{{ $pillar->description }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="section section-muted">
        <div class="site-container registration-grid" data-reveal-group>
            <div data-reveal>
                <x-section-heading eyebrow="Informasi program" title="Kenali program sebelum mendaftar" :description="$tpq?->info_description" />
                @if ($hasDetails)
                    <dl class="detail-list surface-card">
                        @if (filled($tpq?->info_age_range))
                            <div>
                                <dt>Usia</dt>
                                <dd>{{ $tpq->info_age_range }}</dd>
                            </div>
                        @endif
                        @if ($schedules->isNotEmpty())
                            <div>
                                <dt>Jadwal</dt>
                                <dd>
                                    <ul class="tpq-schedule-list">
                                        @foreach ($schedules as $schedule)
                                            <li>
                                                <strong>{{ $schedule->name }}</strong>
                                                <span class="tabular-nums">{{ $schedule->label() }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </dd>
                            </div>
                        @endif
                        @if (filled($tpq?->info_fee))
                            <div>
                                <dt>Biaya</dt>
                                <dd>{{ $tpq->info_fee }}</dd>
                            </div>
                        @endif
                    </dl>
                @endif
            </div>
            <aside data-reveal class="registration-card">
                <p class="eyebrow eyebrow-light">Pendaftaran TPQ</p>
                <h2>{{ $tpq?->registration_title ?: 'Pendaftaran santri baru' }}</h2>
                @if ($tpq?->registration_description)
                    <p>{{ $tpq->registration_description }}</p>
                @endif
                @if ($tpq?->registration_phone)
                    <strong class="tabular-nums">{{ $tpq->registration_phone }}</strong>
                @endif
                @if ($registrationUrl)
                    <a class="button button-gold button-full" target="__blank" href="{{ $registrationUrl }}">Daftar TPQ</a>
                @endif
                @if ($whatsappUrl)
                    <a class="button button-outline-light button-full" target="__blank" href="{{ $whatsappUrl }}">Tanya
                        via WhatsApp</a>
                @endif
            </aside>
        </div>
    </section>

    @if ($faqs->isNotEmpty())
        <section class="section">
            <div class="site-container">
                <div data-reveal><x-section-heading eyebrow="Sebelum mendaftar" title="Pertanyaan yang sering diajukan" />
                </div>
                <div data-reveal-group @class([
                    'card-grid',
                    'card-grid-three' => $faqs->count() % 3 === 0,
                    'card-grid-two' => $faqs->count() % 3 !== 0,
                ])>
                    @foreach ($faqs as $faq)
                        <article data-reveal class="question-card">
                            <h3>{{ $faq->question }}</h3>
                            <p>{{ $faq->answer }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($documentations->isNotEmpty())
        <section @class(['section', 'section-muted' => $faqs->isNotEmpty()])>
            <div class="site-container">
                <div data-reveal><x-section-heading eyebrow="Dokumentasi" title="Kegiatan belajar santri" /></div>
                <ul class="documentation-grid" data-reveal-group>
                    @foreach ($documentations as $documentation)
                        @php $caption = $documentation->caption ?: $documentation->image->alt; @endphp
                        <li data-reveal>
                            <figure>
                                <a href="{{ $documentation->image->url() }}" target="_blank" rel="noopener">
                                    <img src="{{ $documentation->image->url() }}"
                                        alt="{{ $caption ?: 'Dokumentasi kegiatan TPQ Nurul Haqq' }}"
                                        @if ($documentation->image->width) width="{{ $documentation->image->width }}" height="{{ $documentation->image->height }}" @endif
                                        loading="lazy" decoding="async">
                                </a>
                                @if ($caption)
                                    <figcaption>{{ $caption }}</figcaption>
                                @endif
                            </figure>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    <x-donation-cta />
@endsection
