<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Dashboard\Concerns\IndonesianValidationMessages;
use App\Models\TvDisplaySetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TvDisplayController extends Controller
{
    use IndonesianValidationMessages;

    public function edit(): View
    {
        return view('dashboard.tv', [
            'setting' => TvDisplaySetting::resolved(),
            'weekdays' => TvDisplaySetting::weekdayOptions(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        // Buang baris jadwal yang benar-benar kosong agar tidak mengganggu jika admin klik Tambah lalu batal mengisi.
        $rawSchedules = array_values(array_filter(
            (array) $request->input('ikrar_schedules', []),
            fn ($row): bool => is_array($row) && (trim((string) ($row['start'] ?? '')) !== '' || trim((string) ($row['end'] ?? '')) !== ''),
        ));

        $payload = [
            ...$request->all(),
            'ikrar_schedules' => $rawSchedules,
        ];

        $validator = Validator::make(
            $payload,
            [
                'slide_interval_seconds' => ['required', 'integer', 'min:5', 'max:120'],
                'show_doa_slide' => ['boolean'],
                'ikrar_enabled' => ['boolean'],
                'ikrar_title' => ['required', 'string', 'max:160'],
                'ikrar_subtitle' => ['nullable', 'string', 'max:255'],
                'ikrar_content' => ['required', 'string', 'max:4000'],
                'ikrar_schedules' => ['required', 'array', 'min:1', 'max:12'],
                'ikrar_schedules.*.start' => ['required', 'date_format:H:i'],
                'ikrar_schedules.*.end' => ['required', 'date_format:H:i'],
                'ikrar_days' => ['nullable', 'array'],
                'ikrar_days.*' => ['integer', 'between:1,7'],
            ],
            [
                ...$this->validationMessages(),
                'ikrar_schedules.required' => 'Tambahkan minimal 1 jadwal jam tampil Ikrar TPQ.',
                'ikrar_schedules.min' => 'Tambahkan minimal 1 jadwal jam tampil Ikrar TPQ.',
                'ikrar_schedules.max' => 'Maksimal 12 jadwal jam tampil per hari.',
                'date_format' => ':Attribute harus memakai format jam JJ:MM (contoh 16:00).',
            ],
            [
                'slide_interval_seconds' => 'durasi tiap slide',
                'show_doa_slide' => 'slide doa harian',
                'ikrar_enabled' => 'tampilan Ikrar TPQ',
                'ikrar_title' => 'judul Ikrar TPQ',
                'ikrar_subtitle' => 'keterangan singkat Ikrar TPQ',
                'ikrar_content' => 'isi Ikrar TPQ',
                'ikrar_schedules' => 'jadwal jam Ikrar TPQ',
                'ikrar_schedules.*.start' => 'jam mulai',
                'ikrar_schedules.*.end' => 'jam selesai',
                'ikrar_days' => 'hari tampil Ikrar TPQ',
            ],
        );

        $validator->after(function ($validator) use ($rawSchedules): void {
            foreach ($rawSchedules as $index => $row) {
                $start = trim((string) ($row['start'] ?? ''));
                $end = trim((string) ($row['end'] ?? ''));

                if ($start !== '' && $end !== '' && $end <= $start) {
                    $validator->errors()->add(
                        "ikrar_schedules.{$index}.end",
                        'Jam selesai harus lebih lambat dari jam mulai.',
                    );
                }
            }
        });

        if ($validator->fails()) {
            throw (new ValidationException($validator))
                ->errorBag('tv')
                ->redirectTo(route('dashboard.tv'));
        }

        $data = $validator->validated();
        $schedules = array_values(array_map(
            fn (array $row): array => [
                'start' => trim($row['start']),
                'end' => trim($row['end']),
            ],
            $data['ikrar_schedules'],
        ));
        usort($schedules, fn (array $a, array $b): int => strcmp($a['start'], $b['start']));

        $days = array_values(array_unique(array_map('intval', $data['ikrar_days'] ?? [])));
        sort($days);

        $setting = TvDisplaySetting::current() ?? new TvDisplaySetting;
        $setting->fill([
            'slide_interval_seconds' => (int) $data['slide_interval_seconds'],
            'show_doa_slide' => $request->boolean('show_doa_slide'),
            'ikrar_enabled' => $request->boolean('ikrar_enabled'),
            'ikrar_title' => trim($data['ikrar_title']),
            'ikrar_subtitle' => filled($data['ikrar_subtitle'] ?? null) ? trim((string) $data['ikrar_subtitle']) : null,
            'ikrar_content' => trim($data['ikrar_content']),
            'ikrar_schedules' => $schedules,
            'ikrar_days' => $days,
        ])->save();

        return to_route('dashboard.tv')
            ->with('status', 'Pengaturan Layar TV & Ikrar TPQ berhasil disimpan.');
    }
}
