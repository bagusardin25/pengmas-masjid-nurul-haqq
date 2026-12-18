<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Generator QR Code mandiri (ISO/IEC 18004, mode Byte, Error Correction Level M, Versi 1–10)
 * yang menghasilkan SVG vektor tajam tanpa dependensi eksternal maupun permintaan jaringan.
 */
class QrCodeSvg
{
    /**
     * Tabel kapasitas & struktur blok Reed-Solomon untuk Error Correction Level M (Versi 1–10).
     * Format: [totalDataCodewords, ecPerBlock, g1Blocks, g1Data, g2Blocks, g2Data].
     *
     * @var array<int, array{0: int, 1: int, 2: int, 3: int, 4: int, 5: int}>
     */
    private const VERSION_M_SPECS = [
        1 => [16, 10, 1, 16, 0, 0],
        2 => [28, 16, 1, 28, 0, 0],
        3 => [44, 26, 1, 44, 0, 0],
        4 => [64, 18, 2, 32, 0, 0],
        5 => [86, 24, 2, 43, 0, 0],
        6 => [108, 16, 4, 27, 0, 0],
        7 => [124, 18, 4, 31, 0, 0],
        8 => [154, 22, 2, 38, 2, 39],
        9 => [182, 22, 3, 36, 2, 37],
        10 => [216, 26, 4, 43, 1, 44],
    ];

    /**
     * Koordinat pusat alignment pattern untuk Versi 1–10.
     *
     * @var array<int, list<int>>
     */
    private const ALIGNMENT_PATTERNS = [
        1 => [],
        2 => [6, 18],
        3 => [6, 22],
        4 => [6, 26],
        5 => [6, 30],
        6 => [6, 34],
        7 => [6, 22, 38],
        8 => [6, 24, 42],
        9 => [6, 26, 46],
        10 => [6, 28, 50],
    ];

    /**
     * Bit version information 18-bit BCH(18,6) untuk Versi 7–10.
     *
     * @var array<int, int>
     */
    private const VERSION_INFO_BITS = [
        7 => 0x07C94,
        8 => 0x085BC,
        9 => 0x09A99,
        10 => 0x0A4D3,
    ];

    /**
     * Bit format information 15-bit untuk EC Level M (00) + mask 0..7 (sudah di-XOR 0x5412).
     *
     * @var array<int, int>
     */
    private const FORMAT_INFO_M = [
        0 => 0x5412,
        1 => 0x5125,
        2 => 0x5E7C,
        3 => 0x5B4B,
        4 => 0x45F9,
        5 => 0x40CE,
        6 => 0x4F97,
        7 => 0x4AA0,
    ];

    /**
     * Bangun matriks boolean QR Code (true = modul gelap, false = modul terang).
     *
     * @return list<list<bool>>
     */
    public function matrix(string $payload): array
    {
        $bytes = array_values(unpack('C*', $payload) ?: []);
        $length = count($bytes);
        $version = $this->selectVersion($length);
        $size = 17 + (4 * $version);

        $codewords = $this->encodeCodewords($bytes, $version);

        $modules = array_fill(0, $size, array_fill(0, $size, false));
        $isFunction = array_fill(0, $size, array_fill(0, $size, false));

        $this->placeFunctionPatterns($modules, $isFunction, $version, $size);
        $this->placeDataBits($modules, $isFunction, $codewords, $size);

        $bestMask = 0;
        $bestPenalty = PHP_INT_MAX;
        $bestMatrix = $modules;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = $this->applyMask($modules, $isFunction, $mask, $size);
            $this->writeFormatBits($candidate, $mask, $size);
            $penalty = $this->calculatePenalty($candidate, $size);

            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $bestMask = $mask;
                $bestMatrix = $candidate;
            }
        }

        $this->writeFormatBits($bestMatrix, $bestMask, $size);

        return $bestMatrix;
    }

    /**
     * Render QR Code menjadi elemen SVG inline yang siap ditampilkan di HTML/Blade.
     */
    public function svg(string $payload, string $foreground = '#0b3b2c', string $background = '#ffffff', int $quietZone = 4): string
    {
        $matrix = $this->matrix($payload);
        $size = count($matrix);
        $total = $size + ($quietZone * 2);

        $paths = [];
        for ($y = 0; $y < $size; $y++) {
            $x = 0;
            while ($x < $size) {
                if (! $matrix[$y][$x]) {
                    $x++;

                    continue;
                }

                $runStart = $x;
                while ($x < $size && $matrix[$y][$x]) {
                    $x++;
                }

                $runLength = $x - $runStart;
                $px = $runStart + $quietZone;
                $py = $y + $quietZone;
                $paths[] = "M{$px} {$py}h{$runLength}v1h-{$runLength}z";
            }
        }

        $pathData = implode('', $paths);
        $fg = htmlspecialchars($foreground, ENT_QUOTES, 'UTF-8');
        $bg = htmlspecialchars($background, ENT_QUOTES, 'UTF-8');

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" shape-rendering="crispEdges" role="img" aria-label="Kode QR"><rect width="%d" height="%d" fill="%s"/><path d="%s" fill="%s"/></svg>',
            $total,
            $total,
            $total,
            $total,
            $bg,
            $pathData,
            $fg,
        );
    }

    private function selectVersion(int $byteLength): int
    {
        foreach (self::VERSION_M_SPECS as $version => $spec) {
            $countBits = $version <= 9 ? 8 : 16;
            $capacityBits = $spec[0] * 8;
            $requiredBits = 4 + $countBits + ($byteLength * 8);

            if ($requiredBits <= $capacityBits) {
                return $version;
            }
        }

        throw new InvalidArgumentException('Teks QR Code terlalu panjang (maksimal 213 byte).');
    }

    /**
     * @param  list<int>  $bytes
     * @return list<int>
     */
    private function encodeCodewords(array $bytes, int $version): array
    {
        [$totalDataCodewords, $ecPerBlock, $g1Blocks, $g1Data, $g2Blocks, $g2Data] = self::VERSION_M_SPECS[$version];
        $countBits = $version <= 9 ? 8 : 16;

        $bits = [];
        // Mode indicator: Byte (0100)
        $this->appendBits($bits, 0b0100, 4);
        // Character count indicator
        $this->appendBits($bits, count($bytes), $countBits);

        foreach ($bytes as $byte) {
            $this->appendBits($bits, $byte, 8);
        }

        $capacityBits = $totalDataCodewords * 8;
        $terminatorLen = min(4, $capacityBits - count($bits));
        $this->appendBits($bits, 0, $terminatorLen);

        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $dataCodewords = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $val = 0;
            for ($b = 0; $b < 8; $b++) {
                $val = ($val << 1) | $bits[$i + $b];
            }
            $dataCodewords[] = $val;
        }

        $padBytes = [0xEC, 0x11];
        $padIdx = 0;
        while (count($dataCodewords) < $totalDataCodewords) {
            $dataCodewords[] = $padBytes[$padIdx % 2];
            $padIdx++;
        }

        // Bagi ke blok-blok & hitung Reed-Solomon EC untuk tiap blok
        $dataBlocks = [];
        $ecBlocks = [];
        $offset = 0;
        $generator = $this->reedSolomonGenerator($ecPerBlock);

        $blockSizes = array_merge(
            array_fill(0, $g1Blocks, $g1Data),
            array_fill(0, $g2Blocks, $g2Data),
        );

        foreach ($blockSizes as $blockSize) {
            $block = array_slice($dataCodewords, $offset, $blockSize);
            $offset += $blockSize;
            $dataBlocks[] = $block;
            $ecBlocks[] = $this->reedSolomonRemainder($block, $generator);
        }

        // Interleave data codewords lalu EC codewords
        $result = [];
        $maxDataLen = max($g1Data, $g2Data);
        for ($i = 0; $i < $maxDataLen; $i++) {
            foreach ($dataBlocks as $block) {
                if (isset($block[$i])) {
                    $result[] = $block[$i];
                }
            }
        }

        for ($i = 0; $i < $ecPerBlock; $i++) {
            foreach ($ecBlocks as $ec) {
                $result[] = $ec[$i];
            }
        }

        return $result;
    }

    /**
     * @param  list<int>  $bits
     */
    private function appendBits(array &$bits, int $value, int $length): void
    {
        for ($i = $length - 1; $i >= 0; $i--) {
            $bits[] = ($value >> $i) & 1;
        }
    }

    /**
     * @return list<int>
     */
    private function reedSolomonGenerator(int $degree): array
    {
        $poly = [1];
        $root = 1;

        for ($i = 0; $i < $degree; $i++) {
            $next = array_fill(0, count($poly) + 1, 0);
            foreach ($poly as $j => $coef) {
                $next[$j] ^= $coef;
                $next[$j + 1] ^= $this->gfMultiply($coef, $root);
            }
            $poly = $next;
            $root = $this->gfMultiply($root, 2);
        }

        // Buang koefisien leading 1
        return array_slice($poly, 1);
    }

    /**
     * @param  list<int>  $data
     * @param  list<int>  $generator
     * @return list<int>
     */
    private function reedSolomonRemainder(array $data, array $generator): array
    {
        $degree = count($generator);
        $rem = array_fill(0, $degree, 0);

        foreach ($data as $byte) {
            $factor = $byte ^ $rem[0];
            array_shift($rem);
            $rem[] = 0;

            for ($i = 0; $i < $degree; $i++) {
                $rem[$i] ^= $this->gfMultiply($generator[$i], $factor);
            }
        }

        return $rem;
    }

    private function gfMultiply(int $a, int $b): int
    {
        $res = 0;
        for ($i = 0; $i < 8; $i++) {
            if (($b & 1) !== 0) {
                $res ^= $a;
            }
            $hiBit = ($a & 0x80) !== 0;
            $a = ($a << 1) & 0xFF;
            if ($hiBit) {
                $a ^= 0x1D;
            }
            $b >>= 1;
        }

        return $res;
    }

    /**
     * @param  list<list<bool>>  $modules
     * @param  list<list<bool>>  $isFunction
     */
    private function placeFunctionPatterns(array &$modules, array &$isFunction, int $version, int $size): void
    {
        // Timing patterns
        for ($i = 0; $i < $size; $i++) {
            $dark = ($i % 2) === 0;
            $this->setFunctionModule($modules, $isFunction, 6, $i, $dark);
            $this->setFunctionModule($modules, $isFunction, $i, 6, $dark);
        }

        // Finder patterns + separator (3 sudut)
        $this->placeFinderPattern($modules, $isFunction, 3, 3, $size);
        $this->placeFinderPattern($modules, $isFunction, $size - 4, 3, $size);
        $this->placeFinderPattern($modules, $isFunction, 3, $size - 4, $size);

        // Alignment patterns
        $centers = self::ALIGNMENT_PATTERNS[$version];
        $count = count($centers);
        for ($i = 0; $i < $count; $i++) {
            for ($j = 0; $j < $count; $j++) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $count - 1) || ($i === $count - 1 && $j === 0)) {
                    continue;
                }
                $this->placeAlignmentPattern($modules, $isFunction, $centers[$i], $centers[$j]);
            }
        }

        // Reserve format info area + dark module
        $this->writeFormatBits($modules, 0, $size, $isFunction);
        $this->setFunctionModule($modules, $isFunction, 8, $size - 8, true);

        // Version info (khusus Versi >= 7)
        if (isset(self::VERSION_INFO_BITS[$version])) {
            $bits = self::VERSION_INFO_BITS[$version];
            for ($i = 0; $i < 18; $i++) {
                $bit = (($bits >> $i) & 1) === 1;
                $a = $size - 11 + ($i % 3);
                $b = intdiv($i, 3);
                $this->setFunctionModule($modules, $isFunction, $a, $b, $bit);
                $this->setFunctionModule($modules, $isFunction, $b, $a, $bit);
            }
        }
    }

    /**
     * @param  list<list<bool>>  $modules
     * @param  list<list<bool>>  $isFunction
     */
    private function placeFinderPattern(array &$modules, array &$isFunction, int $cx, int $cy, int $size): void
    {
        for ($dy = -4; $dy <= 4; $dy++) {
            for ($dx = -4; $dx <= 4; $dx++) {
                $x = $cx + $dx;
                $y = $cy + $dy;
                if ($x < 0 || $x >= $size || $y < 0 || $y >= $size) {
                    continue;
                }
                $dist = max(abs($dx), abs($dy));
                $dark = $dist !== 2 && $dist !== 4;
                $this->setFunctionModule($modules, $isFunction, $x, $y, $dark);
            }
        }
    }

    /**
     * @param  list<list<bool>>  $modules
     * @param  list<list<bool>>  $isFunction
     */
    private function placeAlignmentPattern(array &$modules, array &$isFunction, int $cx, int $cy): void
    {
        for ($dy = -2; $dy <= 2; $dy++) {
            for ($dx = -2; $dx <= 2; $dx++) {
                $dark = max(abs($dx), abs($dy)) !== 1;
                $this->setFunctionModule($modules, $isFunction, $cx + $dx, $cy + $dy, $dark);
            }
        }
    }

    /**
     * @param  list<list<bool>>  $modules
     * @param  list<list<bool>>|null  $isFunction
     */
    private function writeFormatBits(array &$modules, int $mask, int $size, ?array &$isFunction = null): void
    {
        $bits = self::FORMAT_INFO_M[$mask];

        // Di sekitar finder kiri-atas (vertical & horizontal)
        for ($i = 0; $i <= 5; $i++) {
            $bit = (($bits >> $i) & 1) === 1;
            $this->setFormatModule($modules, $isFunction, 8, $i, $bit);
        }
        $this->setFormatModule($modules, $isFunction, 8, 7, (($bits >> 6) & 1) === 1);
        $this->setFormatModule($modules, $isFunction, 8, 8, (($bits >> 7) & 1) === 1);
        $this->setFormatModule($modules, $isFunction, 7, 8, (($bits >> 8) & 1) === 1);
        for ($i = 9; $i < 15; $i++) {
            $bit = (($bits >> $i) & 1) === 1;
            $this->setFormatModule($modules, $isFunction, 14 - $i, 8, $bit);
        }

        // Salinan di kanan-atas & kiri-bawah
        for ($i = 0; $i < 8; $i++) {
            $bit = (($bits >> $i) & 1) === 1;
            $this->setFormatModule($modules, $isFunction, $size - 1 - $i, 8, $bit);
        }
        for ($i = 8; $i < 15; $i++) {
            $bit = (($bits >> $i) & 1) === 1;
            $this->setFormatModule($modules, $isFunction, 8, $size - 15 + $i, $bit);
        }
    }

    /**
     * @param  list<list<bool>>  $modules
     * @param  list<list<bool>>  $isFunction
     */
    private function setFunctionModule(array &$modules, array &$isFunction, int $x, int $y, bool $dark): void
    {
        $modules[$y][$x] = $dark;
        $isFunction[$y][$x] = true;
    }

    /**
     * @param  list<list<bool>>  $modules
     * @param  list<list<bool>>|null  $isFunction
     */
    private function setFormatModule(array &$modules, ?array &$isFunction, int $x, int $y, bool $dark): void
    {
        $modules[$y][$x] = $dark;
        if ($isFunction !== null) {
            $isFunction[$y][$x] = true;
        }
    }

    /**
     * @param  list<list<bool>>  $modules
     * @param  list<list<bool>>  $isFunction
     * @param  list<int>  $codewords
     */
    private function placeDataBits(array &$modules, array $isFunction, array $codewords, int $size): void
    {
        $bitIndex = 0;
        $totalBits = count($codewords) * 8;
        $upward = true;

        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }

            for ($step = 0; $step < $size; $step++) {
                $y = $upward ? ($size - 1 - $step) : $step;

                for ($dx = 0; $dx < 2; $dx++) {
                    $x = $right - $dx;
                    if ($isFunction[$y][$x]) {
                        continue;
                    }

                    $dark = false;
                    if ($bitIndex < $totalBits) {
                        $byte = $codewords[$bitIndex >> 3];
                        $dark = (($byte >> (7 - ($bitIndex & 7))) & 1) === 1;
                        $bitIndex++;
                    }
                    $modules[$y][$x] = $dark;
                }
            }

            $upward = ! $upward;
        }
    }

    /**
     * @param  list<list<bool>>  $modules
     * @param  list<list<bool>>  $isFunction
     * @return list<list<bool>>
     */
    private function applyMask(array $modules, array $isFunction, int $mask, int $size): array
    {
        $result = $modules;

        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($isFunction[$y][$x]) {
                    continue;
                }

                $invert = match ($mask) {
                    0 => (($x + $y) % 2) === 0,
                    1 => ($y % 2) === 0,
                    2 => ($x % 3) === 0,
                    3 => (($x + $y) % 3) === 0,
                    4 => ((intdiv($y, 2) + intdiv($x, 3)) % 2) === 0,
                    5 => ((($x * $y) % 2) + (($x * $y) % 3)) === 0,
                    6 => (((($x * $y) % 2) + (($x * $y) % 3)) % 2) === 0,
                    7 => (((($x + $y) % 2) + (($x * $y) % 3)) % 2) === 0,
                    default => false,
                };

                if ($invert) {
                    $result[$y][$x] = ! $result[$y][$x];
                }
            }
        }

        return $result;
    }

    /**
     * Penilaian penalti mask standar ISO/IEC 18004 (4 aturan penalti).
     *
     * @param  list<list<bool>>  $matrix
     */
    private function calculatePenalty(array $matrix, int $size): int
    {
        $penalty = 0;

        // Aturan 1: 5+ modul warna sama berurutan (horizontal & vertikal)
        for ($y = 0; $y < $size; $y++) {
            $runColor = $matrix[$y][0];
            $runLen = 1;
            for ($x = 1; $x < $size; $x++) {
                if ($matrix[$y][$x] === $runColor) {
                    $runLen++;
                } else {
                    if ($runLen >= 5) {
                        $penalty += 3 + ($runLen - 5);
                    }
                    $runColor = $matrix[$y][$x];
                    $runLen = 1;
                }
            }
            if ($runLen >= 5) {
                $penalty += 3 + ($runLen - 5);
            }
        }

        for ($x = 0; $x < $size; $x++) {
            $runColor = $matrix[0][$x];
            $runLen = 1;
            for ($y = 1; $y < $size; $y++) {
                if ($matrix[$y][$x] === $runColor) {
                    $runLen++;
                } else {
                    if ($runLen >= 5) {
                        $penalty += 3 + ($runLen - 5);
                    }
                    $runColor = $matrix[$y][$x];
                    $runLen = 1;
                }
            }
            if ($runLen >= 5) {
                $penalty += 3 + ($runLen - 5);
            }
        }

        // Aturan 2: Blok 2×2 warna sama
        for ($y = 0; $y < $size - 1; $y++) {
            for ($x = 0; $x < $size - 1; $x++) {
                $c = $matrix[$y][$x];
                if ($c === $matrix[$y][$x + 1] && $c === $matrix[$y + 1][$x] && $c === $matrix[$y + 1][$x + 1]) {
                    $penalty += 3;
                }
            }
        }

        // Aturan 3: Pola mirip finder (1:1:3:1:1 dengan 4 terang di salah satu sisi)
        $finderA = [true, false, true, true, true, false, true, false, false, false, false];
        $finderB = [false, false, false, false, true, false, true, true, true, false, true];
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x <= $size - 11; $x++) {
                $slice = array_slice($matrix[$y], $x, 11);
                if ($slice === $finderA || $slice === $finderB) {
                    $penalty += 40;
                }
            }
        }
        for ($x = 0; $x < $size; $x++) {
            for ($y = 0; $y <= $size - 11; $y++) {
                $slice = [];
                for ($k = 0; $k < 11; $k++) {
                    $slice[] = $matrix[$y + $k][$x];
                }
                if ($slice === $finderA || $slice === $finderB) {
                    $penalty += 40;
                }
            }
        }

        // Aturan 4: Keseimbangan proporsi gelap vs terang
        $darkCount = 0;
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($matrix[$y][$x]) {
                    $darkCount++;
                }
            }
        }
        $total = $size * $size;
        $k = intdiv(abs(($darkCount * 20) - ($total * 10)) + $total - 1, $total) - 1;
        $penalty += max(0, $k) * 10;

        return $penalty;
    }
}
