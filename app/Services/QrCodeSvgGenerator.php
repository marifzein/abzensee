<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Pure-PHP ISO/IEC 18004 QR Code SVG generator (Byte mode, ECC Level M, Versions 1-6).
 * Generates crisp inline SVG without external libraries or CDN dependencies.
 */
class QrCodeSvgGenerator
{
    /**
     * Version table for ECC Level M:
     * [version => [size, totalDataCodewords, [block1Count, block1DataCw, block2Count, block2DataCw], eccPerBlock, alignmentCoords]]
     *
     * @var array<int, array{0:int, 1:int, 2:array{0:int,1:int,2:int,3:int}, 3:int, 4:list<int>}>
     */
    private const VERSION_SPEC = [
        1 => [21, 16, [1, 16, 0, 0], 10, []],
        2 => [25, 28, [1, 28, 0, 0], 16, [6, 18]],
        3 => [29, 44, [1, 44, 0, 0], 26, [6, 22]],
        4 => [33, 64, [2, 32, 0, 0], 18, [6, 26]],
        5 => [37, 86, [2, 43, 0, 0], 24, [6, 30]],
        6 => [41, 108, [4, 27, 0, 0], 16, [6, 34]],
    ];

    /**
     * Precomputed 15-bit format info for ECC Level M (00) + Mask 0..7.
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

    public function generateSvg(string $data, int $sizePx = 140): string
    {
        $bytes = array_values(unpack('C*', $data) ?: []);
        $byteLen = count($bytes);

        if ($byteLen === 0) {
            throw new InvalidArgumentException('QR data cannot be empty.');
        }

        $version = $this->selectVersion($byteLen);
        [$gridSize, $totalDataCw, $blockSpec, $eccPerBlock, $alignCoords] = self::VERSION_SPEC[$version];

        $dataCodewords = $this->encodeByteData($bytes, $totalDataCw);
        $finalStream = $this->buildErrorCorrectionStream($dataCodewords, $blockSpec, $eccPerBlock);

        $baseGrid = array_fill(0, $gridSize, array_fill(0, $gridSize, null));
        $reserved = array_fill(0, $gridSize, array_fill(0, $gridSize, false));

        $this->placeFunctionPatterns($baseGrid, $reserved, $gridSize, $alignCoords);
        $this->placeDataBits($baseGrid, $reserved, $gridSize, $finalStream);

        $bestMask = 0;
        $bestScore = PHP_INT_MAX;
        $bestGrid = $baseGrid;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = $this->applyMask($baseGrid, $reserved, $gridSize, $mask);
            $this->placeFormatInfo($candidate, $gridSize, self::FORMAT_INFO_M[$mask]);
            $score = $this->evaluatePenalty($candidate, $gridSize);

            if ($score < $bestScore) {
                $bestScore = $score;
                $bestMask = $mask;
                $bestGrid = $candidate;
            }
        }

        unset($bestMask);

        return $this->renderSvg($bestGrid, $gridSize, $sizePx);
    }

    private function selectVersion(int $byteLen): int
    {
        // Byte mode overhead: 4 bits mode + 8 bits length = 12 bits -> max bytes = totalDataCw - 2
        foreach (self::VERSION_SPEC as $version => $spec) {
            if ($byteLen <= ($spec[1] - 2)) {
                return $version;
            }
        }

        throw new InvalidArgumentException('QR data exceeds supported length (max 106 bytes).');
    }

    /**
     * @param  list<int>  $bytes
     * @return list<int>
     */
    private function encodeByteData(array $bytes, int $totalDataCw): array
    {
        $bits = [];
        $pushBits = static function (int $value, int $count) use (&$bits): void {
            for ($i = $count - 1; $i >= 0; $i--) {
                $bits[] = ($value >> $i) & 1;
            }
        };

        // Mode indicator: Byte (0100)
        $pushBits(0b0100, 4);
        // Character count indicator (8 bits for versions 1-9)
        $pushBits(count($bytes), 8);

        foreach ($bytes as $byte) {
            $pushBits($byte, 8);
        }

        $maxBits = $totalDataCw * 8;
        $terminatorLen = min(4, $maxBits - count($bits));
        for ($i = 0; $i < $terminatorLen; $i++) {
            $bits[] = 0;
        }

        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $codewords = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $byte = 0;
            for ($j = 0; $j < 8; $j++) {
                $byte = ($byte << 1) | $bits[$i + $j];
            }
            $codewords[] = $byte;
        }

        $padBytes = [0xEC, 0x11];
        $padIndex = 0;
        while (count($codewords) < $totalDataCw) {
            $codewords[] = $padBytes[$padIndex % 2];
            $padIndex++;
        }

        return $codewords;
    }

    /**
     * @param  list<int>  $dataCodewords
     * @param  array{0:int,1:int,2:int,3:int}  $blockSpec
     * @return list<int>
     */
    private function buildErrorCorrectionStream(array $dataCodewords, array $blockSpec, int $eccPerBlock): array
    {
        [$g1Count, $g1Size, $g2Count, $g2Size] = $blockSpec;
        $generator = $this->rsGeneratorPoly($eccPerBlock);

        $dataBlocks = [];
        $eccBlocks = [];
        $offset = 0;

        for ($b = 0; $b < $g1Count; $b++) {
            $block = array_slice($dataCodewords, $offset, $g1Size);
            $offset += $g1Size;
            $dataBlocks[] = $block;
            $eccBlocks[] = $this->rsRemainder($block, $generator, $eccPerBlock);
        }

        for ($b = 0; $b < $g2Count; $b++) {
            $block = array_slice($dataCodewords, $offset, $g2Size);
            $offset += $g2Size;
            $dataBlocks[] = $block;
            $eccBlocks[] = $this->rsRemainder($block, $generator, $eccPerBlock);
        }

        $stream = [];
        $maxDataLen = max($g1Size, $g2Size);
        for ($i = 0; $i < $maxDataLen; $i++) {
            foreach ($dataBlocks as $block) {
                if (isset($block[$i])) {
                    $stream[] = $block[$i];
                }
            }
        }

        for ($i = 0; $i < $eccPerBlock; $i++) {
            foreach ($eccBlocks as $ecc) {
                $stream[] = $ecc[$i];
            }
        }

        return $stream;
    }

    /**
     * @return list<int>
     */
    private function rsGeneratorPoly(int $degree): array
    {
        $poly = [1];
        for ($i = 0; $i < $degree; $i++) {
            $factor = [1, $this->gfPow($i)];
            $next = array_fill(0, count($poly) + 1, 0);
            foreach ($poly as $pIdx => $pVal) {
                foreach ($factor as $fIdx => $fVal) {
                    $next[$pIdx + $fIdx] ^= $this->gfMul($pVal, $fVal);
                }
            }
            $poly = $next;
        }

        return $poly;
    }

    /**
     * @param  list<int>  $data
     * @param  list<int>  $generator
     * @return list<int>
     */
    private function rsRemainder(array $data, array $generator, int $eccLen): array
    {
        $result = array_merge($data, array_fill(0, $eccLen, 0));
        $dataLen = count($data);

        for ($i = 0; $i < $dataLen; $i++) {
            $factor = $result[$i];
            if ($factor === 0) {
                continue;
            }
            for ($j = 0; $j < count($generator); $j++) {
                $result[$i + $j] ^= $this->gfMul($generator[$j], $factor);
            }
        }

        return array_slice($result, $dataLen);
    }

    private function gfPow(int $exp): int
    {
        $val = 1;
        for ($i = 0; $i < $exp; $i++) {
            $val <<= 1;
            if ($val & 0x100) {
                $val ^= 0x11D;
            }
        }

        return $val;
    }

    private function gfMul(int $a, int $b): int
    {
        $res = 0;
        while ($b > 0) {
            if ($b & 1) {
                $res ^= $a;
            }
            $a <<= 1;
            if ($a & 0x100) {
                $a ^= 0x11D;
            }
            $b >>= 1;
        }

        return $res;
    }

    /**
     * @param  list<list<bool|null>>  $grid
     * @param  list<list<bool>>  $reserved
     * @param  list<int>  $alignCoords
     */
    private function placeFunctionPatterns(array &$grid, array &$reserved, int $size, array $alignCoords): void
    {
        // Finder patterns + separators
        $this->placeFinder($grid, $reserved, $size, 0, 0);
        $this->placeFinder($grid, $reserved, $size, $size - 7, 0);
        $this->placeFinder($grid, $reserved, $size, 0, $size - 7);

        // Timing patterns
        for ($i = 8; $i < $size - 8; $i++) {
            $val = ($i % 2 === 0);
            $grid[6][$i] = $val;
            $reserved[6][$i] = true;
            $grid[$i][6] = $val;
            $reserved[$i][6] = true;
        }

        // Alignment patterns
        if (count($alignCoords) >= 2) {
            foreach ($alignCoords as $cy) {
                foreach ($alignCoords as $cx) {
                    if ($reserved[$cy][$cx]) {
                        continue;
                    }
                    for ($dy = -2; $dy <= 2; $dy++) {
                        for ($dx = -2; $dx <= 2; $dx++) {
                            $dist = max(abs($dx), abs($dy));
                            $grid[$cy + $dy][$cx + $dx] = ($dist !== 1);
                            $reserved[$cy + $dy][$cx + $dx] = true;
                        }
                    }
                }
            }
        }

        // Dark module
        $grid[$size - 8][8] = true;
        $reserved[$size - 8][8] = true;

        // Reserve format information areas
        for ($i = 0; $i < 9; $i++) {
            if ($i !== 6) {
                $reserved[8][$i] = true;
                $reserved[$i][8] = true;
            }
        }
        for ($i = 0; $i < 8; $i++) {
            $reserved[8][$size - 1 - $i] = true;
            if ($i < 7) {
                $reserved[$size - 1 - $i][8] = true;
            }
        }
    }

    /**
     * @param  list<list<bool|null>>  $grid
     * @param  list<list<bool>>  $reserved
     */
    private function placeFinder(array &$grid, array &$reserved, int $size, int $top, int $left): void
    {
        for ($dy = -1; $dy <= 7; $dy++) {
            for ($dx = -1; $dx <= 7; $dx++) {
                $y = $top + $dy;
                $x = $left + $dx;
                if ($y < 0 || $y >= $size || $x < 0 || $x >= $size) {
                    continue;
                }
                $isDark = ($dy >= 0 && $dy <= 6 && $dx >= 0 && $dx <= 6)
                    && ($dy === 0 || $dy === 6 || $dx === 0 || $dx === 6 || ($dy >= 2 && $dy <= 4 && $dx >= 2 && $dx <= 4));
                $grid[$y][$x] = $isDark;
                $reserved[$y][$x] = true;
            }
        }
    }

    /**
     * @param  list<list<bool|null>>  $grid
     * @param  list<list<bool>>  $reserved
     * @param  list<int>  $stream
     */
    private function placeDataBits(array &$grid, array $reserved, int $size, array $stream): void
    {
        $bits = [];
        foreach ($stream as $byte) {
            for ($i = 7; $i >= 0; $i--) {
                $bits[] = (($byte >> $i) & 1) === 1;
            }
        }

        $bitIdx = 0;
        $bitCount = count($bits);
        $upward = true;

        for ($col = $size - 1; $col >= 1; $col -= 2) {
            if ($col === 6) {
                $col--;
            }

            for ($step = 0; $step < $size; $step++) {
                $row = $upward ? ($size - 1 - $step) : $step;
                for ($offset = 0; $offset < 2; $offset++) {
                    $c = $col - $offset;
                    if (! $reserved[$row][$c]) {
                        $grid[$row][$c] = $bitIdx < $bitCount ? $bits[$bitIdx] : false;
                        $bitIdx++;
                    }
                }
            }

            $upward = ! $upward;
        }
    }

    /**
     * @param  list<list<bool|null>>  $baseGrid
     * @param  list<list<bool>>  $reserved
     * @return list<list<bool>>
     */
    private function applyMask(array $baseGrid, array $reserved, int $size, int $mask): array
    {
        $grid = [];
        for ($r = 0; $r < $size; $r++) {
            $row = [];
            for ($c = 0; $c < $size; $c++) {
                $val = (bool) $baseGrid[$r][$c];
                if (! $reserved[$r][$c] && $this->maskCondition($mask, $r, $c)) {
                    $val = ! $val;
                }
                $row[] = $val;
            }
            $grid[] = $row;
        }

        return $grid;
    }

    private function maskCondition(int $mask, int $r, int $c): bool
    {
        return match ($mask) {
            0 => ($r + $c) % 2 === 0,
            1 => $r % 2 === 0,
            2 => $c % 3 === 0,
            3 => ($r + $c) % 3 === 0,
            4 => (intdiv($r, 2) + intdiv($c, 3)) % 2 === 0,
            5 => (($r * $c) % 2) + (($r * $c) % 3) === 0,
            6 => ((($r * $c) % 2) + (($r * $c) % 3)) % 2 === 0,
            7 => ((($r + $c) % 2) + (($r * $c) % 3)) % 2 === 0,
            default => false,
        };
    }

    /**
     * @param  list<list<bool>>  $grid
     */
    private function placeFormatInfo(array &$grid, int $size, int $formatBits): void
    {
        for ($i = 0; $i < 15; $i++) {
            $bit = (($formatBits >> $i) & 1) === 1;

            if ($i < 6) {
                $grid[8][$i] = $bit;
            } elseif ($i < 8) {
                $grid[8][$i + 1] = $bit;
            } else {
                $grid[8][$size - 15 + $i] = $bit;
            }

            if ($i < 8) {
                $grid[$size - 1 - $i][8] = $bit;
            } elseif ($i < 9) {
                $grid[7][8] = $bit;
            } else {
                $grid[14 - $i][8] = $bit;
            }
        }
    }

    /**
     * @param  list<list<bool>>  $grid
     */
    private function evaluatePenalty(array $grid, int $size): int
    {
        $penalty = 0;

        for ($r = 0; $r < $size; $r++) {
            $run = 1;
            for ($c = 1; $c < $size; $c++) {
                if ($grid[$r][$c] === $grid[$r][$c - 1]) {
                    $run++;
                } else {
                    if ($run >= 5) {
                        $penalty += 3 + ($run - 5);
                    }
                    $run = 1;
                }
            }
            if ($run >= 5) {
                $penalty += 3 + ($run - 5);
            }
        }

        for ($c = 0; $c < $size; $c++) {
            $run = 1;
            for ($r = 1; $r < $size; $r++) {
                if ($grid[$r][$c] === $grid[$r - 1][$c]) {
                    $run++;
                } else {
                    if ($run >= 5) {
                        $penalty += 3 + ($run - 5);
                    }
                    $run = 1;
                }
            }
            if ($run >= 5) {
                $penalty += 3 + ($run - 5);
            }
        }

        for ($r = 0; $r < $size - 1; $r++) {
            for ($c = 0; $c < $size - 1; $c++) {
                $val = $grid[$r][$c];
                if ($val === $grid[$r][$c + 1] && $val === $grid[$r + 1][$c] && $val === $grid[$r + 1][$c + 1]) {
                    $penalty += 3;
                }
            }
        }

        return $penalty;
    }

    /**
     * @param  list<list<bool>>  $grid
     */
    private function renderSvg(array $grid, int $gridSize, int $sizePx): string
    {
        $quiet = 2;
        $viewSize = $gridSize + ($quiet * 2);
        $paths = [];

        for ($r = 0; $r < $gridSize; $r++) {
            for ($c = 0; $c < $gridSize; $c++) {
                if ($grid[$r][$c]) {
                    $x = $c + $quiet;
                    $y = $r + $quiet;
                    $paths[] = "M{$x},{$y}h1v1h-1z";
                }
            }
        }

        $d = implode('', $paths);

        return '<svg xmlns="http://www.w3.org/2000/svg" width="'.$sizePx.'" height="'.$sizePx.'" viewBox="0 0 '.$viewSize.' '.$viewSize.'" shape-rendering="crispEdges" role="img" aria-label="QR Code Siswa">'
            .'<rect width="'.$viewSize.'" height="'.$viewSize.'" fill="#ffffff"/>'
            .'<path d="'.$d.'" fill="#0f172a"/>'
            .'</svg>';
    }
}
