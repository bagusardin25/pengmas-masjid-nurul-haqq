<?php

use App\Models\TvDisplaySetting;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
});

test('guests cannot open or update TV display settings', function () {
    $this->get(route('dashboard.tv'))->assertRedirect(route('login'));
    $this->put(route('dashboard.tv.update'), [])->assertRedirect(route('login'));
});

test('admin can view and save TV slide and multiple dynamic Ikrar TPQ schedules', function () {
    $this->actingAs($this->user)
        ->get(route('dashboard.tv'))
        ->assertOk()
        ->assertSee('Layar TV Masjid')
        ->assertSee('+ Tambah Jadwal')
        ->assertSee('Pratinjau Ikrar TPQ');

    $this->actingAs($this->user)
        ->put(route('dashboard.tv.update'), [
            'slide_interval_seconds' => 20,
            'show_doa_slide' => '1',
            'ikrar_enabled' => '1',
            'ikrar_title' => 'Ikrar Santri TPQ Nurul Haqq',
            'ikrar_subtitle' => 'Dibaca bersama sebelum mengaji',
            'ikrar_content' => "1. Rajin sholat.\n2. Hormat kepada guru.",
            'ikrar_schedules' => [
                ['start' => '18:00', 'end' => '18:15'],
                ['start' => '05:30', 'end' => '05:45'],
                ['start' => '16:00', 'end' => '16:20'],
                ['start' => '20:30', 'end' => '20:45'],
            ],
            'ikrar_days' => ['1', '3', '5'],
        ])
        ->assertRedirect(route('dashboard.tv'))
        ->assertSessionHas('status');

    $setting = TvDisplaySetting::current();

    expect($setting)->not->toBeNull()
        ->and($setting->slide_interval_seconds)->toBe(20)
        ->and($setting->show_doa_slide)->toBeTrue()
        ->and($setting->ikrar_enabled)->toBeTrue()
        ->and($setting->ikrar_title)->toBe('Ikrar Santri TPQ Nurul Haqq')
        ->and($setting->ikrarScheduleWindows())->toBe([
            ['start' => '05:30', 'end' => '05:45'],
            ['start' => '16:00', 'end' => '16:20'],
            ['start' => '18:00', 'end' => '18:15'],
            ['start' => '20:30', 'end' => '20:45'],
        ])
        ->and($setting->normalizedIkrarDays())->toBe([1, 3, 5])
        ->and($setting->ikrarLines())->toBe(['Rajin sholat.', 'Hormat kepada guru.']);
});

test('TV display settings reject invalid time ranges and empty schedules', function () {
    $this->actingAs($this->user)
        ->from(route('dashboard.tv'))
        ->put(route('dashboard.tv.update'), [
            'slide_interval_seconds' => 3,
            'show_doa_slide' => '1',
            'ikrar_enabled' => '1',
            'ikrar_title' => 'Ikrar',
            'ikrar_content' => 'Rajin mengaji.',
            'ikrar_schedules' => [
                ['start' => '16:30', 'end' => '16:00'],
                ['start' => '18:00', 'end' => ''],
            ],
        ])
        ->assertRedirect(route('dashboard.tv'))
        ->assertSessionHasErrors([
            'slide_interval_seconds',
            'ikrar_schedules.0.end',
            'ikrar_schedules.1.end',
        ], null, 'tv');
});
