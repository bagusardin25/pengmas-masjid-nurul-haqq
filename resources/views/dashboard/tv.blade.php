@extends('layouts.dashboard')

@section('title', 'Layar TV Masjid')
@section('breadcrumb', 'Layar TV Masjid')

@php
    $errorBag = $errors->getBag('tv');
    $selectedDays = $errorBag->any()
        ? array_map('intval', (array) old('ikrar_days', []))
        : $setting->normalizedIkrarDays();

    $initialSchedules = $errorBag->any()
        ? array_values(array_map(
            fn ($row) => [
                'start' => is_array($row) ? (string) ($row['start'] ?? '') : '',
                'end' => is_array($row) ? (string) ($row['end'] ?? '') : '',
            ],
            (array) old('ikrar_schedules', []),
        ))
        : $setting->ikrarScheduleWindows();

    if ($initialSchedules === []) {
        $initialSchedules = \App\Models\TvDisplaySetting::DEFAULT_IKRAR_SCHEDULES;
    }

    $scheduleErrors = [];
    foreach ($errorBag->messages() as $key => $messages) {
        if (str_starts_with($key, 'ikrar_schedules.')) {
            $scheduleErrors[$key] = $messages[0] ?? '';
        }
    }
@endphp

@section('content')
    <div class="dash-page">
        <header class="dash-page-header">
            <div>
                <p class="dash-eyebrow">Kelola situs</p>
                <h1>Layar TV Masjid</h1>
                <p>Atur pergantian slide doa harian dan jadwal tampil otomatis <strong>Ikrar Santri TPQ</strong> di TV masjid.</p>
            </div>
            <div class="dash-header-actions">
                <a class="dash-button dash-button-ghost" href="{{ route('tv.display', ['preview' => 'ikrar']) }}" target="_blank" rel="noopener">
                    Pratinjau Ikrar TPQ
                </a>
                <a class="dash-button dash-button-primary" href="{{ route('tv.display') }}" target="_blank" rel="noopener">
                    Buka Layar TV
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14 3h7v7"></path>
                        <path d="m10 14 11-11"></path>
                        <path d="M19 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h6"></path>
                    </svg>
                </a>
            </div>
        </header>

        @if (session('status'))
            <div class="dash-alert dash-toast" role="status"
                x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 6 9 17l-5-5"></path>
                </svg>
                {{ session('status') }}
                <button type="button" class="dash-toast-close" @click="show = false" aria-label="Tutup pemberitahuan">&times;</button>
            </div>
        @endif

        <section class="dash-panel" aria-labelledby="tv-settings-title">
            <header class="dash-panel-header">
                <h2 id="tv-settings-title">Pengaturan Tampilan &amp; Ikrar TPQ</h2>
                <p>Jadwal Ikrar TPQ saat ini: <strong>{{ $setting->ikrarScheduleSummary() }}</strong></p>
            </header>

            <form method="POST" action="{{ route('dashboard.tv.update') }}" class="dash-form">
                @csrf
                @method('PUT')

                <fieldset class="dash-fieldset">
                    <legend>Slide Informasi &amp; Doa Harian</legend>
                    <p class="dash-fieldset-lead">Layar TV akan bergeser otomatis antara daftar kegiatan masjid dan doa harian acak agar tampilan tetap hidup dan bermanfaat bagi jamaah.</p>
                    <div class="dash-grid-two">
                        <x-dashboard.visibility
                            bag="tv"
                            name="show_doa_slide"
                            label="Slide Doa Harian Acak"
                            on-text="Aktif (bergantian otomatis)"
                            off-text="Nonaktif (hanya info masjid)"
                            :checked="$setting->show_doa_slide" />

                        <x-dashboard.field
                            bag="tv"
                            name="slide_interval_seconds"
                            label="Lama tampil tiap slide (detik)"
                            type="number"
                            :value="$setting->slide_interval_seconds"
                            required
                            hint="Isi antara 5 sampai 120 detik. Disarankan 15 detik." />
                    </div>
                </fieldset>

                <fieldset class="dash-fieldset" x-data="{
                    schedules: @js($initialSchedules),
                    errors: @js($scheduleErrors),
                    addSchedule() {
                        if (this.schedules.length >= 12) return;
                        this.schedules.push({ start: '', end: '' });
                    },
                    removeSchedule(index) {
                        if (this.schedules.length <= 1) return;
                        this.schedules.splice(index, 1);
                    },
                }">
                    <legend>Jadwal Otomatis Ikrar Santri TPQ</legend>
                    <p class="dash-fieldset-lead">Saat memasuki jam di bawah ini, layar TV otomatis berganti menampilkan teks Ikrar TPQ. Bisa ditambah lebih dari 1 jadwal (misalnya saat bulan Ramadhan bisa 3–4 sesi mengaji sehari).</p>

                    <x-dashboard.visibility
                        bag="tv"
                        name="ikrar_enabled"
                        label="Tampilkan Ikrar TPQ otomatis sesuai jadwal"
                        on-text="Aktif sesuai jam"
                        off-text="Dimatikan"
                        :checked="$setting->ikrar_enabled" />

                    <div class="dash-field">
                        <span class="dash-check-label">Daftar jam tampil (WIB)</span>

                        <div class="dash-schedule-rows">
                            <template x-for="(slot, index) in schedules" :key="index">
                                <div class="dash-schedule-row">
                                    <span class="dash-schedule-badge" x-text="'Jadwal ' + (index + 1)"></span>

                                    <div class="dash-field" :class="{ 'has-error': errors['ikrar_schedules.' + index + '.start'] }">
                                        <label :for="'ikrar-start-' + index">Jam mulai (WIB)</label>
                                        <input :id="'ikrar-start-' + index"
                                            type="time"
                                            :name="'ikrar_schedules[' + index + '][start]'"
                                            x-model="slot.start"
                                            required>
                                        <p class="dash-error"
                                            x-show="errors['ikrar_schedules.' + index + '.start']"
                                            x-text="errors['ikrar_schedules.' + index + '.start']"></p>
                                    </div>

                                    <div class="dash-field" :class="{ 'has-error': errors['ikrar_schedules.' + index + '.end'] }">
                                        <label :for="'ikrar-end-' + index">Jam selesai (WIB)</label>
                                        <input :id="'ikrar-end-' + index"
                                            type="time"
                                            :name="'ikrar_schedules[' + index + '][end]'"
                                            x-model="slot.end"
                                            required>
                                        <p class="dash-error"
                                            x-show="errors['ikrar_schedules.' + index + '.end']"
                                            x-text="errors['ikrar_schedules.' + index + '.end']"></p>
                                    </div>

                                    <button type="button"
                                        class="dash-button dash-button-danger-ghost dash-schedule-remove"
                                        x-show="schedules.length > 1"
                                        @click="removeSchedule(index)">
                                        Hapus
                                    </button>
                                </div>
                            </template>
                        </div>

                        <div class="dash-schedule-add-wrap">
                            <button type="button"
                                class="dash-button dash-button-ghost"
                                @click="addSchedule()"
                                :disabled="schedules.length >= 12">
                                + Tambah Jadwal
                            </button>
                            <span class="dash-hint">Tekan <strong>+ Tambah Jadwal</strong> bila ingin menambah sesi lagi (maks. 12 jadwal per hari).</span>
                        </div>

                        @if ($errorBag->has('ikrar_schedules'))
                            <p class="dash-error">{{ $errorBag->first('ikrar_schedules') }}</p>
                        @endif
                    </div>

                    <div class="dash-field">
                        <span class="dash-check-label">Hari aktif tampil</span>
                        <div class="dash-day-pills" role="group" aria-label="Pilih hari tampil Ikrar TPQ">
                            @foreach ($weekdays as $dayNumber => $dayLabel)
                                <label class="dash-day-pill">
                                    <input type="checkbox" name="ikrar_days[]" value="{{ $dayNumber }}"
                                        @checked(in_array($dayNumber, $selectedDays, true))>
                                    <span>{{ $dayLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p class="dash-hint">Bila semua kotak dikosongkan, Ikrar TPQ akan tampil setiap hari pada jam-jam tersebut.</p>
                        @if ($errorBag->has('ikrar_days'))
                            <p class="dash-error">{{ $errorBag->first('ikrar_days') }}</p>
                        @endif
                    </div>
                </fieldset>

                <fieldset class="dash-fieldset">
                    <legend>Teks Ikrar Santri TPQ</legend>
                    <x-dashboard.field
                        bag="tv"
                        name="ikrar_title"
                        label="Judul Ikrar di layar TV"
                        :value="$setting->ikrar_title"
                        required />

                    <x-dashboard.field
                        bag="tv"
                        name="ikrar_subtitle"
                        label="Kalimat pengantar kecil"
                        :value="$setting->ikrar_subtitle"
                        placeholder="Dibaca bersama sebelum memulai kegiatan mengaji" />

                    <x-dashboard.field
                        bag="tv"
                        name="ikrar_content"
                        label="Butir-butir Ikrar Santri"
                        type="textarea"
                        rows="8"
                        :value="$setting->ikrar_content"
                        required
                        hint="Tulis satu butir ikrar di tiap baris. Nomor urut (1, 2, 3, dst.) akan dibuat otomatis dengan ukuran besar di layar TV." />
                </fieldset>

                <div class="dash-form-actions">
                    <button type="submit" class="dash-button dash-button-primary dash-button-lg">Simpan Pengaturan Layar TV</button>
                    <a class="dash-button dash-button-ghost" href="{{ route('tv.display', ['preview' => 'doa']) }}" target="_blank" rel="noopener">
                        Pratinjau Slide Doa
                    </a>
                </div>
            </form>
        </section>
    </div>
@endsection
