<section class="site-container donation-cta" aria-label="Dukung kegiatan masjid">
    <div
        class="relative isolate overflow-hidden flex flex-wrap items-center justify-between [gap:24px_40px] [padding:clamp(28px,4vw,48px)] rounded-[28px] bg-[linear-gradient(110deg,_#0B3B2C_0%,_#07543D_52%,_#0B3B2C_100%)] text-[#FFFFFF]">
        <svg aria-hidden="true" fill="none" stroke="#1C604A" stroke-width="1"
            class="pointer-events-none absolute inset-0 h-full w-full opacity-[0.7]">
            <defs>
                <pattern id="donation-cta-islamic-pattern" width="96" height="96" patternUnits="userSpaceOnUse">
                    <path d="M48 2 60 14H78V32L94 48 78 64V82H60L48 94 36 82H18V64L2 48 18 32V14H36Z" />
                    <path d="M48 22 56 40 74 48 56 56 48 74 40 56 22 48 40 40Z" />
                    <path d="M0 0 18 14 M96 0 78 14 M0 96 18 82 M96 96 78 82" />
                </pattern>
            </defs>
            <rect x="58%" width="42%" height="100%" fill="url(#donation-cta-islamic-pattern)" />
        </svg>
        <span aria-hidden="true" class="pointer-events-none absolute left-[-14px] top-[8px] h-[8px] w-[52px] rotate-[-28deg] bg-[#E2B84B]"></span>
        <span aria-hidden="true" class="pointer-events-none absolute bottom-[8px] right-[-14px] h-[8px] w-[52px] rotate-[-28deg] bg-[#E2B84B]"></span>
        <div class="relative [flex:1_1_420px] min-w-0">
            <h2 class="[margin:0] text-[clamp(26px,2.6vw,34px)] leading-[1.2] font-extrabold tracking-[-0.01em]">
                Mari bersama memakmurkan masjid</h2>
            <p class="[margin:8px_0_0] text-[17px] text-[#C9D8D1]">Untuk kebaikan dunia dan akhirat.</p>
        </div>
        <div class="relative flex flex-wrap [gap:12px]">
            <a href="{{ route('ziswaf') }}"
                class="inline-flex items-center [gap:10px] min-h-[52px] [padding:0_24px] rounded-[14px] bg-[#E2B84B] text-[#0B3B2C] text-[15px] font-extrabold no-underline w-full md:w-max">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path
                        d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z">
                    </path>
                </svg>Donasi ZISWAF</a>
            <a href="{{ route('jadwal') }}"
                class="inline-flex items-center [gap:10px] min-h-[52px] [padding:0_24px] rounded-[14px] [border:1.5px_solid_rgba(255,255,255,0.5)] text-[#FFFFFF] text-[15px] font-bold no-underline w-full md:w-max">Lihat
                jadwal</a>
        </div>
    </div>
</section>
