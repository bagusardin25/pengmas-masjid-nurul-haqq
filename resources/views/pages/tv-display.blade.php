@extends('layouts.tv')

@section('title', 'Layar Informasi Masjid Nurul Haqq')

@section('content')
    @php
        $showDoaSlide = $tvSetting->show_doa_slide || $previewMode === 'doa';
        $initialSlideKey = match ($previewMode) {
            'kitab' => 'kitab',
            'doa' => 'doa',
            default => 'info',
        };
        $kitabCount = $kitabSchedules->count();
        $ikrarCount = count($ikrarLines);
    @endphp

    <main @class(['tv-screen', 'is-ikrar-active' => $ikrarActiveNow]) data-tv-root>
        <header class="tv-header">
            <div class="tv-brand">
                <img src="{{ asset('images/icons/icon-512.png') }}" alt="Logo Masjid Nurul Haqq">
                <div>
                    <p>MASJID</p>
                    <h1>Nurul Haqq</h1>
                    <span>Yayasan Nurul Haqq</span>
                </div>
            </div>
            <div class="tv-clock-wrap">
                <time class="tv-clock" data-tv-clock aria-label="Waktu WIB">{{ $today->format('H.i.s') }}</time>
                <p>{{ $todayLabel }} <span>WIB</span></p>
                @if (filled($contact?->address))
                    <p class="tv-address">{{ $contact->address }}</p>
                @endif
            </div>
        </header>

        <section class="tv-prayer-panel" aria-labelledby="tv-prayer-heading">
            <div class="tv-section-heading">
                <div>
                    <p class="tv-eyebrow">Jadwal sholat harian</p>
                    <h2 id="tv-prayer-heading">Jadwal sholat</h2>
                </div>
                @if ($prayerSchedule)
                    <div class="tv-countdown-pill" data-tv-countdown>
                        <span class="tv-live-dot" aria-hidden="true"></span>
                        <span data-tv-countdown-text>
                            @if ($nextPrayer)
                                Menuju <strong>{{ $nextPrayer['name'] }}</strong> ({{ $nextPrayer['time'] }} WIB)
                            @else
                                Semua waktu sholat hari ini telah berlalu
                            @endif
                        </span>
                    </div>
                @endif
            </div>

            @if ($prayerSchedule)
                <ol class="tv-prayer-grid" aria-label="Waktu sholat hari ini">
                    @foreach ($prayers as $prayer)
                        <li @class(['tv-prayer-time', 'is-next' => $prayer['is_next']])
                            data-prayer-key="{{ $prayer['key'] }}"
                            data-prayer-time="{{ $prayer['time'] }}"
                            @if ($prayer['is_next']) aria-current="time" @endif>
                            <em class="tv-prayer-badge" aria-hidden="true">Berikutnya</em>
                            <span>{{ $prayer['name'] }}</span>
                            <strong>{{ $prayer['time'] }}</strong>
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="tv-empty tv-prayer-unavailable">Jadwal salat belum tersedia. Silakan coba beberapa saat lagi.</p>
            @endif
        </section>

        {{-- Area Slide Interaktif: Slide 1 (Info Masjid) -> Slide 2 (Ngaji Kitab) -> Slide 3 (Doa Harian) --}}
        <div class="tv-stage" data-tv-stage aria-live="polite">
            <div class="tv-slides-track" data-tv-track>
                {{-- SLIDE 1: Kegiatan Rutin, QR Laporan Keuangan & Agenda Mendatang --}}
                <div @class(['tv-slide', 'is-active' => $initialSlideKey === 'info']) data-tv-slide="info">
                    <div class="tv-content-grid">
                        <section class="tv-panel" aria-labelledby="tv-activities-heading">
                            <div class="tv-section-heading tv-panel-heading">
                                <h2 id="tv-activities-heading">Kegiatan rutin masjid</h2>
                                <span>Jadwal pengurus</span>
                            </div>

                            <div class="tv-routine-list">
                                @forelse ($routines as $routine)
                                    <div class="tv-routine-card">
                                        <span class="tv-list-mark" aria-hidden="true"></span>
                                        <span class="tv-list-body">
                                            <strong>{{ $routine->title }}</strong>
                                            @if ($routine->schedule)
                                                <small>{{ $routine->schedule }}</small>
                                            @endif
                                        </span>
                                        @if ($routine->badge)
                                            <span class="tv-row-pill">{{ $routine->badge }}</span>
                                        @endif
                                    </div>
                                @empty
                                    <p class="tv-empty">Belum ada kegiatan rutin.</p>
                                @endforelse
                            </div>
                        </section>

                        <section class="tv-panel tv-ziswaf-panel" aria-labelledby="tv-ziswaf-heading">
                            <div class="tv-section-heading tv-panel-heading">
                                <h2 id="tv-ziswaf-heading">Informasi ZISWAF &amp; Agenda</h2>
                                <span>Informasi resmi masjid</span>
                            </div>

                            <div class="tv-ziswaf-grid">
                                <div class="tv-reports">
                                    <h3>Laporan keuangan</h3>
                                    <div class="tv-report-qr" data-qr-url="{{ $reportsUrl }}">
                                        <a class="tv-report-qr-code" href="{{ $reportsUrl }}"
                                            aria-label="Kode QR Laporan Keuangan ({{ $reportsUrl }})">
                                            {!! $reportsQrSvg !!}
                                        </a>
                                        <span class="tv-qr-caption">Pindai QR untuk laporan kas</span>
                                    </div>
                                </div>

                                <div class="tv-agenda tv-agenda-side">
                                    <h3>Agenda mendatang</h3>
                                    @forelse ($agendas as $agenda)
                                        <div class="tv-agenda-row">
                                            <time datetime="{{ $agenda->date->toDateString() }}">
                                                <strong>{{ $agenda->date->locale('id')->translatedFormat('j') }}</strong>
                                                <span>{{ $agenda->date->locale('id')->translatedFormat('M') }}</span>
                                            </time>
                                            <div>
                                                <strong>{{ $agenda->title }}</strong>
                                                @if ($agenda->speaker)
                                                    <small class="tv-agenda-speaker">{{ $agenda->speaker }}</small>
                                                @endif
                                                <small>{{ $agenda->date->locale('id')->translatedFormat('l, j F Y') }}{{ $agenda->time ? ' · ' . $agenda->time : '' }}</small>
                                            </div>
                                        </div>
                                    @empty
                                        <p class="tv-empty">Belum ada agenda yang diterbitkan.</p>
                                    @endforelse
                                </div>
                            </div>
                        </section>
                    </div>
                </div>

                {{-- SLIDE 2: Jadwal Ngaji Kitab Lengkap --}}
                <div @class(['tv-slide', 'is-active' => $initialSlideKey === 'kitab']) data-tv-slide="kitab">
                    <section @class([
                        'tv-panel',
                        'tv-kitab-panel',
                        'is-many' => $kitabCount > 6 && $kitabCount <= 9,
                        'is-dense' => $kitabCount > 9,
                    ]) aria-labelledby="tv-kitab-heading" data-tv-kitab-card>
                        <div class="tv-section-heading tv-panel-heading">
                            <div>
                                <p class="tv-eyebrow">Kajian rutin masjid</p>
                                <h2 id="tv-kitab-heading">Jadwal Ngaji Kitab</h2>
                            </div>
                            <span>{{ $kitabCount }} jadwal aktif</span>
                        </div>

                        @if ($kitabSchedules->isNotEmpty())
                            <div class="tv-kitab-grid">
                                @foreach ($kitabSchedules as $kitab)
                                    <article class="tv-kitab-item">
                                        <span class="tv-day-badge tv-kitab-day">{{ $kitab->day->label() }}</span>
                                        <div class="tv-kitab-info">
                                            <strong>{{ $kitab->title }}</strong>
                                            <p class="tv-kitab-speaker">{{ $kitab->speaker }}</p>
                                            <small class="tv-kitab-time">
                                                {{ $kitab->time }}@if (filled($kitab->location)) &middot; {{ $kitab->location }}@endif
                                            </small>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        @else
                            <p class="tv-empty">Belum ada jadwal ngaji kitab.</p>
                        @endif
                    </section>
                </div>

                {{-- SLIDE 3: Doa Harian Acak --}}
                @if ($showDoaSlide)
                    <div @class(['tv-slide', 'tv-slide-doa', 'is-active' => $initialSlideKey === 'doa']) data-tv-slide="doa">
                        <section class="tv-doa-card" aria-labelledby="tv-doa-title" data-tv-doa-card>
                            <div class="tv-doa-head">
                                <div class="tv-doa-meta">
                                    <span class="tv-doa-eyebrow">Doa Harian</span>
                                    <span class="tv-doa-source" data-tv-doa-source>{{ $initialDua['source'] ?? 'Doa Harian' }}</span>
                                </div>
                                <h2 id="tv-doa-title" class="tv-doa-title" data-tv-doa-title>
                                    {{ $initialDua['title'] ?? 'Doa Mohon Kebaikan Dunia dan Akhirat' }}
                                </h2>
                            </div>

                            <div class="tv-doa-body">
                                <p class="tv-doa-arab" dir="rtl" lang="ar" data-tv-doa-arab>
                                    {{ $initialDua['arab'] ?? '' }}
                                </p>
                                <div class="tv-doa-divider" aria-hidden="true"><span></span></div>
                                <p class="tv-doa-meaning" data-tv-doa-meaning>
                                    “{{ $initialDua['meaning'] ?? '' }}”
                                </p>
                            </div>
                        </section>
                    </div>
                @endif
            </div>

            {{-- Mode Khusus Terjadwal: Ikrar Santri TPQ (tampil otomatis sesuai jam di Admin) --}}
            <section @class(['tv-ikrar-overlay', 'is-visible' => $ikrarActiveNow])
                data-tv-ikrar
                aria-labelledby="tv-ikrar-heading"
                aria-hidden="{{ $ikrarActiveNow ? 'false' : 'true' }}">
                <div @class([
                    'tv-ikrar-card',
                    'is-many' => $ikrarCount > 6 && $ikrarCount <= 12,
                    'is-dense' => $ikrarCount > 12,
                ]) data-tv-ikrar-card>
                    <header class="tv-ikrar-header">
                        <div class="tv-ikrar-badge">
                            <span class="tv-live-dot" aria-hidden="true"></span>
                            <span>
                                @if ($previewMode === 'ikrar')
                                    Pratinjau Ikrar TPQ &middot; {{ $tvSetting->ikrarScheduleSummary() }}
                                @else
                                    Waktu Ikrar Santri TPQ &middot; {{ $tvSetting->ikrarScheduleSummary() }}
                                @endif
                            </span>
                        </div>
                        <h2 id="tv-ikrar-heading">{{ $tvSetting->ikrar_title }}</h2>
                        @if (filled($tvSetting->ikrar_subtitle))
                            <p class="tv-ikrar-subtitle">{{ $tvSetting->ikrar_subtitle }}</p>
                        @endif
                    </header>

                    <ol class="tv-ikrar-list">
                        @foreach ($ikrarLines as $index => $line)
                            <li class="tv-ikrar-item" style="--i: {{ $index }}">
                                <span class="tv-ikrar-num" aria-hidden="true">{{ $index + 1 }}</span>
                                <span class="tv-ikrar-text">{{ $line }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>
        </div>

        <footer class="tv-footer">
            <span>Informasi Masjid Nurul Haqq</span>

            <div class="tv-slide-controls" data-tv-controls>
                <button type="button" @class(['tv-slide-pill', 'is-active' => $initialSlideKey === 'info']) data-tv-goto="0">Informasi Masjid</button>
                <button type="button" @class(['tv-slide-pill', 'is-active' => $initialSlideKey === 'kitab']) data-tv-goto="1">Ngaji Kitab</button>
                @if ($showDoaSlide)
                    <button type="button" @class(['tv-slide-pill', 'is-active' => $initialSlideKey === 'doa']) data-tv-goto="2">Doa Harian</button>
                @endif
                <div class="tv-progress-bar" aria-hidden="true">
                    <span data-tv-progress></span>
                </div>
            </div>

            <span class="tv-footer-schedule">
                @if ($tvSetting->ikrar_enabled)
                    Ikrar TPQ: {{ $tvSetting->ikrarScheduleSummary() }}
                @else
                    Layar Informasi Resmi
                @endif
            </span>
        </footer>
    </main>
@endsection

@push('scripts')
    <script>
        (() => {
            const config = @json($tvConfig);
            const root = document.querySelector('[data-tv-root]');
            const clockEl = document.querySelector('[data-tv-clock]');
            const countdownEl = document.querySelector('[data-tv-countdown-text]');
            const prayerNodes = Array.from(document.querySelectorAll('[data-prayer-key]'));
            const slides = Array.from(document.querySelectorAll('[data-tv-slide]'));
            const pills = Array.from(document.querySelectorAll('[data-tv-goto]'));
            const progressEl = document.querySelector('[data-tv-progress]');
            const ikrarOverlay = document.querySelector('[data-tv-ikrar]');
            const ikrarCard = document.querySelector('[data-tv-ikrar-card]');
            const kitabCard = document.querySelector('[data-tv-kitab-card]');
            const doaCard = document.querySelector('[data-tv-doa-card]');
            const reportBox = document.querySelector('.tv-reports');
            const reportQrCode = document.querySelector('.tv-report-qr-code');
            const doaTitleEl = document.querySelector('[data-tv-doa-title]');
            const doaSourceEl = document.querySelector('[data-tv-doa-source]');
            const doaArabEl = document.querySelector('[data-tv-doa-arab]');
            const doaMeaningEl = document.querySelector('[data-tv-doa-meaning]');

            const jakartaParts = (date) => {
                // WIB (Asia/Jakarta) selalu UTC+7 sepanjang tahun; aman meski WebView TV tanpa ICU lengkap.
                const wib = new Date(date.getTime() + (7 * 3600000));
                const utcDay = wib.getUTCDay(); // 0=Ahad .. 6=Sabtu
                const dayIso = utcDay === 0 ? 7 : utcDay;
                const hour = wib.getUTCHours();
                const minute = wib.getUTCMinutes();
                const second = wib.getUTCSeconds();
                return {
                    dayIso,
                    hour,
                    minute,
                    second,
                    totalSeconds: hour * 3600 + minute * 60 + second,
                    totalMinutes: hour * 60 + minute,
                };
            };

            const toMinutes = (hhmm) => {
                if (!hhmm || !/^\d{2}:\d{2}$/.test(hhmm)) return null;
                const parts = hhmm.split(':');
                return parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10);
            };

            const pad2 = (n) => (n < 10 ? '0' + n : String(n));

            // 1. Live Clock + Countdown + Highlight Waktu Sholat
            const updateClockAndPrayers = () => {
                const now = new Date();
                const jkt = jakartaParts(now);

                if (clockEl) {
                    clockEl.textContent = `${pad2(jkt.hour)}.${pad2(jkt.minute)}.${pad2(jkt.second)}`;
                }

                if (Array.isArray(config.prayers) && config.prayers.length > 0) {
                    let nextPrayer = null;
                    for (const p of config.prayers) {
                        const mins = toMinutes(p.time);
                        if (mins !== null && mins * 60 > jkt.totalSeconds) {
                            nextPrayer = { key: p.key, name: p.name, time: p.time, seconds: mins * 60 };
                            break;
                        }
                    }

                    prayerNodes.forEach((node) => {
                        const key = node.getAttribute('data-prayer-key');
                        const mins = toMinutes(node.getAttribute('data-prayer-time'));
                        const isNext = nextPrayer && nextPrayer.key === key;
                        const isPassed = mins !== null && mins * 60 <= jkt.totalSeconds;

                        node.classList.toggle('is-next', Boolean(isNext));
                        node.classList.toggle('is-passed', !isNext && Boolean(isPassed));

                        if (isNext) {
                            node.setAttribute('aria-current', 'time');
                        } else {
                            node.removeAttribute('aria-current');
                        }
                    });

                    if (countdownEl) {
                        if (nextPrayer) {
                            const diff = Math.max(0, nextPrayer.seconds - jkt.totalSeconds);
                            const h = Math.floor(diff / 3600);
                            const m = Math.floor((diff % 3600) / 60);
                            const s = diff % 60;
                            const label = h > 0
                                ? `${h} jam ${pad2(m)} menit ${pad2(s)} detik`
                                : `${m} menit ${pad2(s)} detik`;
                            countdownEl.innerHTML = `Menuju <strong>${nextPrayer.name}</strong> &middot; ${label}`;
                        } else {
                            countdownEl.textContent = 'Semua waktu sholat hari ini telah berlalu';
                        }
                    }
                }

                // 2. Cek Jadwal Otomatis Ikrar TPQ
                if (ikrarOverlay && root) {
                    let shouldShowIkrar = false;
                    if (config.preview === 'ikrar') {
                        shouldShowIkrar = true;
                    } else if (config.preview === null && config.ikrar && config.ikrar.enabled) {
                        const days = Array.isArray(config.ikrar.days) ? config.ikrar.days : [];
                        const dayOk = days.length === 0 || days.includes(jkt.dayIso);
                        if (dayOk && Array.isArray(config.ikrar.windows)) {
                            for (const w of config.ikrar.windows) {
                                const start = toMinutes(w.start);
                                const end = toMinutes(w.end);
                                if (start !== null && end !== null && end > start && jkt.totalMinutes >= start && jkt.totalMinutes < end) {
                                    shouldShowIkrar = true;
                                    break;
                                }
                            }
                        }
                    }

                    const wasVisible = ikrarOverlay.classList.contains('is-visible');
                    if (shouldShowIkrar !== wasVisible) {
                        ikrarOverlay.classList.toggle('is-visible', shouldShowIkrar);
                        ikrarOverlay.setAttribute('aria-hidden', shouldShowIkrar ? 'false' : 'true');
                        root.classList.toggle('is-ikrar-active', shouldShowIkrar);
                        if (shouldShowIkrar) {
                            window.requestAnimationFrame(fitIkrarCard);
                        }
                    }
                }
            };

            // 3. Auto-fit anti-potong untuk Kartu Ikrar, Ngaji Kitab, dan Doa Harian
            const autoFit = (card, cssVar, minScale = 0.62) => {
                if (!card || card.clientHeight === 0) return;
                let scale = 1;
                card.style.setProperty(cssVar, '1');
                while (card.scrollHeight > card.clientHeight && scale > minScale) {
                    scale = Math.round((scale - 0.04) * 100) / 100;
                    card.style.setProperty(cssVar, String(scale));
                }
            };

            const fitIkrarCard = () => autoFit(ikrarCard, '--ikrar-scale', 0.58);
            const fitKitabCard = () => autoFit(kitabCard, '--kitab-scale', 0.62);
            const fitDuaCard = () => autoFit(doaCard, '--doa-scale', 0.64);

            const duas = Array.isArray(config.duas) ? config.duas : [];
            let duaIndex = 0;

            const renderDua = (idx, animate = true) => {
                if (duas.length === 0) return;
                const dua = duas[idx % duas.length];
                if (doaTitleEl) doaTitleEl.textContent = dua.title;
                if (doaSourceEl) doaSourceEl.textContent = dua.source;
                if (doaArabEl) doaArabEl.textContent = dua.arab;
                if (doaMeaningEl) doaMeaningEl.textContent = `“${dua.meaning}”`;

                if (doaCard) {
                    const arabLen = (dua.arab || '').length;
                    const meaningLen = (dua.meaning || '').length;
                    const isLong = arabLen > 150 || meaningLen > 210 || (arabLen + meaningLen) > 320;
                    const isMedium = !isLong && (arabLen > 85 || meaningLen > 125);

                    doaCard.classList.toggle('is-long', isLong);
                    doaCard.classList.toggle('is-medium', isMedium);
                    fitDuaCard();

                    if (animate) {
                        doaCard.classList.remove('is-refreshing');
                        void doaCard.offsetWidth;
                        doaCard.classList.add('is-refreshing');
                    }
                }
            };

            const findSlideIndex = (key) => slides.findIndex((s) => s.getAttribute('data-tv-slide') === key);

            let activeSlide = (() => {
                if (config.preview === 'kitab') return Math.max(0, findSlideIndex('kitab'));
                if (config.preview === 'doa') return Math.max(0, findSlideIndex('doa'));
                return 0;
            })();

            const intervalMs = Math.max(5000, Number(config.slideIntervalMs) || 15000);
            let slideTimer = null;

            const restartProgressBar = () => {
                if (!progressEl) return;
                progressEl.style.transition = 'none';
                progressEl.style.width = '0%';
                void progressEl.offsetWidth;
                progressEl.style.transition = `width ${intervalMs}ms linear`;
                progressEl.style.width = '100%';
            };

            const goToSlide = (targetIndex) => {
                if (slides.length <= 1) return;
                const nextIndex = ((targetIndex % slides.length) + slides.length) % slides.length;
                const nextSlideEl = slides[nextIndex];
                const nextKey = nextSlideEl ? nextSlideEl.getAttribute('data-tv-slide') : null;

                if (nextKey === 'doa' && activeSlide !== nextIndex && duas.length > 1) {
                    duaIndex = (duaIndex + 1) % duas.length;
                    renderDua(duaIndex);
                }

                slides.forEach((slide, idx) => {
                    slide.classList.toggle('is-active', idx === nextIndex);
                    slide.classList.toggle('is-prev', idx < nextIndex);
                });

                pills.forEach((pill, idx) => {
                    pill.classList.toggle('is-active', idx === nextIndex);
                });

                if (nextKey === 'doa') fitDuaCard();
                if (nextKey === 'kitab') fitKitabCard();

                activeSlide = nextIndex;
                restartProgressBar();
            };

            const scheduleNextSlide = () => {
                if (slides.length <= 1) return;
                window.clearInterval(slideTimer);
                restartProgressBar();
                slideTimer = window.setInterval(() => {
                    if (ikrarOverlay && ikrarOverlay.classList.contains('is-visible')) {
                        return;
                    }
                    if (config.preview === 'kitab') {
                        restartProgressBar();
                        return;
                    }
                    if (config.preview === 'doa') {
                        duaIndex = (duaIndex + 1) % Math.max(1, duas.length);
                        renderDua(duaIndex);
                        restartProgressBar();
                        return;
                    }
                    goToSlide(activeSlide + 1);
                }, intervalMs);
            };

            pills.forEach((pill) => {
                pill.addEventListener('click', () => {
                    const target = parseInt(pill.getAttribute('data-tv-goto') || '0', 10);
                    goToSlide(target);
                    scheduleNextSlide();
                });
            });

            window.addEventListener('keydown', (event) => {
                if (slides.length <= 1) return;
                if (event.key === 'ArrowRight') {
                    goToSlide(activeSlide + 1);
                    scheduleNextSlide();
                } else if (event.key === 'ArrowLeft') {
                    goToSlide(activeSlide - 1);
                    scheduleNextSlide();
                }
            });

            const fitQrCode = () => {
                if (!reportBox || !reportQrCode) return;
                reportQrCode.style.width = '';
                reportQrCode.style.height = '';

                const boxH = reportBox.clientHeight;
                const boxW = reportBox.clientWidth;
                if (boxH <= 0 || boxW <= 0) return;

                const heading = reportBox.querySelector('h3');
                const caption = reportBox.querySelector('.tv-qr-caption');
                const usedH = (heading ? heading.offsetHeight + 10 : 0) + (caption ? caption.offsetHeight + 12 : 0) + 12;
                const avail = Math.floor(Math.min(boxW - 4, boxH - usedH));

                if (avail > 80 && reportQrCode.offsetHeight > avail) {
                    reportQrCode.style.width = avail + 'px';
                    reportQrCode.style.height = avail + 'px';
                }
            };

            const fitAll = () => {
                fitQrCode();
                fitDuaCard();
                fitKitabCard();
                fitIkrarCard();
            };

            // 4. Auto-Scale Virtual Stage untuk Smart TV ber-DPI tinggi (mis. Xiaomi TV 960x540 / 853x480)
            //    agar seluruh konten & QR selalu muat penuh 100% tanpa terpotong atau terasa nge-zoom.
            const applyTvViewportScale = () => {
                if (!root) return;
                const vw = window.innerWidth || document.documentElement.clientWidth || 1280;
                const vh = window.innerHeight || document.documentElement.clientHeight || 720;
                const isLandscape = vw >= vh;
                const minDesignW = 1280;
                const minDesignH = 720;

                if (isLandscape && (vw < minDesignW || vh < minDesignH)) {
                    const scale = Math.min(vw / minDesignW, vh / minDesignH);
                    const virtualW = Math.ceil(vw / scale);
                    const virtualH = Math.ceil(vh / scale);

                    document.body.classList.add('is-tv-scaled');
                    root.classList.add('is-tv-scaled');
                    root.style.width = `${virtualW}px`;
                    root.style.height = `${virtualH}px`;
                    root.style.minHeight = `${virtualH}px`;
                    root.style.transform = `scale(${scale})`;
                } else {
                    document.body.classList.remove('is-tv-scaled');
                    root.classList.remove('is-tv-scaled');
                    root.style.width = '';
                    root.style.height = '';
                    root.style.minHeight = '';
                    root.style.transform = '';
                }
            };

            const syncLayout = () => {
                applyTvViewportScale();
                fitAll();
            };

            updateClockAndPrayers();
            window.setInterval(updateClockAndPrayers, 1000);
            if (duas.length > 0) {
                renderDua(duaIndex, false);
            }
            syncLayout();
            window.addEventListener('resize', syncLayout);
            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(syncLayout);
            }
            if (slides.length > 1) {
                goToSlide(activeSlide);
                scheduleNextSlide();
            }
        })();
    </script>
@endpush
