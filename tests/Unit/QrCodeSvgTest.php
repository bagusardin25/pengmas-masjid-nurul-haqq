<?php

use App\Services\QrCodeSvg;

test('qr code generator produces a valid svg with standard finder patterns', function () {
    $qr = new QrCodeSvg;
    $url = 'https://masjidnurulhaqq.com/ziswaf/laporan';

    $matrix = $qr->matrix($url);
    $size = count($matrix);

    // Panjang 42 byte masuk Versi 3 (29x29 modul).
    expect($size)->toBe(29)
        ->and($matrix[0][0])->toBeTrue()
        ->and($matrix[3][3])->toBeTrue()
        ->and($matrix[0][$size - 1])->toBeTrue()
        ->and($matrix[$size - 1][0])->toBeTrue();

    $svg = $qr->svg($url);

    expect($svg)
        ->toStartWith('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 37 37"')
        ->toContain('<path d="')
        ->toEndWith('</svg>');
});

test('qr code generator rejects payloads exceeding version 10 capacity', function () {
    $qr = new QrCodeSvg;

    expect(fn () => $qr->matrix(str_repeat('a', 250)))
        ->toThrow(InvalidArgumentException::class);
});
