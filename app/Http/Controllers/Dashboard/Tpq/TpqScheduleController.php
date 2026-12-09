<?php

namespace App\Http\Controllers\Dashboard\Tpq;

use App\Models\TpqSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TpqScheduleController extends TpqListController
{
    protected string $section = 'jadwal';

    protected string $bag = 'schedule';

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'days' => ['required', 'string', 'max:100'],
            'time' => ['required', 'string', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    protected function attributes(): array
    {
        return [
            'name' => 'nama kelas',
            'days' => 'hari',
            'time' => 'waktu',
            'sort_order' => 'urutan',
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateForm($request);

        TpqSchedule::create($this->withNextSortOrder(TpqSchedule::class, $data));

        return $this->backToSection('Jadwal kelas ditambahkan.');
    }

    public function update(Request $request, TpqSchedule $schedule): RedirectResponse
    {
        $data = $this->validateForm($request, $schedule);

        $schedule->update($this->withoutEmptySortOrder($data));

        return $this->backToSection('Jadwal kelas diperbarui.');
    }

    public function destroy(TpqSchedule $schedule): RedirectResponse
    {
        $schedule->delete();

        return $this->backToSection('Jadwal kelas dihapus.');
    }
}
