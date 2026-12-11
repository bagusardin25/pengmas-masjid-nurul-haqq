@php
    $footerContact = $siteContact->setting();
    $footerWhatsapp = $siteContact->whatsappUrl();
    $traffic = $siteTraffic->stats();
@endphp

<footer class="site-footer">
    <div class="site-container footer-traffic-wrap" data-reveal>
        <div class="footer-traffic" aria-label="Statistik pengunjung situs">
            <div class="footer-traffic-top">
                <div class="footer-traffic-head">
                    <span class="footer-traffic-badge">
                        <span class="prayer-live-dot" aria-hidden="true"></span>
                        STATISTIK PENGUNJUNG
                    </span>
                    <p class="footer-traffic-subtitle">Grafik kunjungan jamaah 7 hari terakhir</p>
                </div>
                <div class="footer-traffic-metrics tabular-nums">
                    <span>Online: <strong>{{ number_format($traffic['online'], 0, ',', '.') }}</strong></span>
                    <span>Hari ini: <strong>{{ number_format($traffic['today_hits'], 0, ',', '.') }}</strong>
                        <small>({{ number_format($traffic['today_visitors'], 0, ',', '.') }} unik)</small></span>
                    <span>Bulan ini: <strong>{{ number_format($traffic['month_hits'], 0, ',', '.') }}</strong></span>
                    <span>Total: <strong>{{ number_format($traffic['total_hits'], 0, ',', '.') }}</strong></span>
                </div>
            </div>
            <div class="footer-chart-box">
                <canvas class="footer-line-chart" data-traffic-chart='@json($traffic['series'])'
                    aria-label="Grafik kunjungan harian 7 hari terakhir" role="img"></canvas>
            </div>
        </div>
    </div>

    <div class="site-container footer-inner">
        <div class="footer-about">
            <a class="brand brand-inverted" href="{{ route('home') }}">
                <span class="footer-brand-logos" aria-hidden="true">
                    <span class="brand-mark">
                        <img src="{{ asset('images/icons/icon-512.png') }}" alt="logo masjid">
                    </span>
                </span>
            </a>
            <a class="brand brand-inverted ms-3" href="https://surabaya.telkomuniversity.ac.id/" aria-label="Telkom University Surabaya">
                <span class="footer-brand-logos" aria-hidden="true">
                    <span class="brand-mark footer-partner-mark">
                        <img class="footer-partner-logo" src="{{ asset('images/logo-telkom-footer.png') }}" alt="logo tus">
                    </span>
                </span>
            </a>
            <p>{{ $footerContact?->address ?? 'Griya Taman Asri Blok FF 08-09, Tawangsari, Kec. Taman, Kabupaten Sidoarjo, Jawa Timur.' }}
            </p>
        </div>
        <div class="footer-links">
            <div>
                <h2>Navigasi</h2>
                <a href="{{ route('home') }}">Beranda</a>
                <a href="{{ route('profil') }}">Profil</a>
                <a href="{{ route('jadwal') }}">Jadwal &amp; Kegiatan</a>
                <a href="{{ route('galeri') }}">Galeri</a>
                <a href="{{ route('kontak') }}">Kontak</a>
            </div>
            <div>
                <h2>Layanan</h2>
                <a href="{{ route('tpq') }}">Program TPQ</a>
                <a href="{{ route('ziswaf') }}">ZISWAF</a>
                <a href="{{ route('ziswaf.laporan') }}">Laporan keuangan</a>
            </div>
            <div>
                <h2>Ikuti kami</h2>
                @if ($footerContact?->instagramUrl())
                    <a href="{{ $footerContact->instagramUrl() }}" target="_blank"
                        rel="noopener noreferrer">Instagram</a>
                @endif
                @if (filled($footerContact?->youtube_url))
                    <a href="{{ $footerContact->youtube_url }}" target="_blank" rel="noopener noreferrer">YouTube</a>
                @endif
                @if ($footerWhatsapp)
                    <a href="{{ $footerWhatsapp }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                @endif
                @if (filled($footerContact?->email))
                    <a href="mailto:{{ $footerContact->email }}">Email</a>
                @endif
            </div>
        </div>
        <div class="footer-bottom">
            <span>© {{ date('Y') }} Masjid Nurul Haqq · Yayasan Nurul Haqq</span>
            <a href="#main-content">Kembali ke atas ↑</a>
        </div>
    </div>
</footer>
