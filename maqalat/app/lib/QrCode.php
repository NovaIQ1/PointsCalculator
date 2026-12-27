<?php
/**
 * مولّد رموز QR مستقل (بدون مكتبات خارجية): نمط البايت، تصحيح أخطاء بمستوى M، الإصدارات 1–10
 * (حتى 213 بايت — يكفي لرابط التحقق المطبوع على الهوية).
 * مبني على مواصفة ISO/IEC 18004.
 */
final class QrCode
{
    /** [مجموع الكلمات, عدد الكتل, كلمات التصحيح لكل كتلة] لمستوى M */
    private const VERSIONS = [
        1 => [26, 1, 10], 2 => [44, 1, 16], 3 => [70, 1, 26], 4 => [100, 2, 18], 5 => [134, 2, 24],
        6 => [172, 4, 16], 7 => [196, 4, 18], 8 => [242, 4, 22], 9 => [292, 5, 22], 10 => [346, 5, 26],
    ];
    private const ALIGN = [
        1 => [], 2 => [6, 18], 3 => [6, 22], 4 => [6, 26], 5 => [6, 30],
        6 => [6, 34], 7 => [6, 22, 38], 8 => [6, 24, 42], 9 => [6, 26, 46], 10 => [6, 28, 50],
    ];

    private int $size;
    /** @var bool[][] */
    private array $modules = [];
    /** @var bool[][] */
    private array $isFunction = [];

    /** @return bool[][] مصفوفة الوحدات [صف][عمود]، true = داكن */
    public static function matrix(string $text): array
    {
        $qr = new self();
        return $qr->encode($text);
    }

    private function encode(string $text): array
    {
        $bytes = array_values(unpack('C*', $text) ?: []);
        $n = count($bytes);
        $version = 0;
        foreach (self::VERSIONS as $v => [$total, $blocks, $ecc]) {
            $capacityBits = ($total - $blocks * $ecc) * 8;
            if (4 + ($v < 10 ? 8 : 16) + 8 * $n <= $capacityBits) {
                $version = $v;
                break;
            }
        }
        if (!$version) {
            throw new InvalidArgumentException('النص أطول من المسموح لرمز QR.');
        }
        [$total, $blocks, $ecc] = self::VERSIONS[$version];
        $dataCw = $total - $blocks * $ecc;

        // البيانات: النمط + الطول + البايتات + الإنهاء + الحشو
        $bits = [];
        $push = function (int $val, int $len) use (&$bits) {
            for ($i = $len - 1; $i >= 0; $i--) {
                $bits[] = ($val >> $i) & 1;
            }
        };
        $push(0b0100, 4);
        $push($n, $version < 10 ? 8 : 16);
        foreach ($bytes as $b) {
            $push($b, 8);
        }
        $cap = $dataCw * 8;
        $push(0, min(4, $cap - count($bits)));
        $push(0, (8 - count($bits) % 8) % 8);
        for ($pad = 0xEC; count($bits) < $cap; $pad ^= 0xEC ^ 0x11) {
            $push($pad, 8);
        }
        $data = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $v = 0;
            for ($j = 0; $j < 8; $j++) {
                $v = ($v << 1) | $bits[$i + $j];
            }
            $data[] = $v;
        }
        $codewords = $this->addEccAndInterleave($data, $total, $blocks, $ecc);

        $this->size = $version * 4 + 17;
        $this->modules = array_fill(0, $this->size, array_fill(0, $this->size, false));
        $this->isFunction = $this->modules;
        $this->drawFunctionPatterns($version);
        $this->drawCodewords($codewords);

        // اختيار القناع الأقل عقوبة
        $best = 0;
        $bestScore = PHP_INT_MAX;
        for ($mask = 0; $mask < 8; $mask++) {
            $this->applyMask($mask);
            $this->drawFormatBits($mask);
            $score = $this->penalty();
            if ($score < $bestScore) {
                $best = $mask;
                $bestScore = $score;
            }
            $this->applyMask($mask); // XOR مرة ثانية يعيد الحالة
        }
        $this->applyMask($best);
        $this->drawFormatBits($best);
        return $this->modules;
    }

    private function set(int $x, int $y, bool $dark): void
    {
        $this->modules[$y][$x] = $dark;
        $this->isFunction[$y][$x] = true;
    }

    private function drawFunctionPatterns(int $version): void
    {
        $s = $this->size;
        for ($i = 0; $i < $s; $i++) {
            $this->set(6, $i, $i % 2 === 0);
            $this->set($i, 6, $i % 2 === 0);
        }
        foreach ([[3, 3], [$s - 4, 3], [3, $s - 4]] as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $x = $cx + $dx;
                    $y = $cy + $dy;
                    if ($x >= 0 && $x < $s && $y >= 0 && $y < $s) {
                        $d = max(abs($dx), abs($dy));
                        $this->set($x, $y, $d !== 2 && $d !== 4);
                    }
                }
            }
        }
        $pos = self::ALIGN[$version];
        $last = count($pos) - 1;
        foreach ($pos as $i => $ax) {
            foreach ($pos as $j => $ay) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $last) || ($i === $last && $j === 0)) {
                    continue;
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $this->set($ax + $dx, $ay + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }
        $this->drawFormatBits(0);
        if ($version >= 7) {
            $rem = $version;
            for ($i = 0; $i < 12; $i++) {
                $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
            }
            $bits = ($version << 12) | $rem;
            for ($i = 0; $i < 18; $i++) {
                $bit = (($bits >> $i) & 1) === 1;
                $a = $s - 11 + $i % 3;
                $b = intdiv($i, 3);
                $this->set($a, $b, $bit);
                $this->set($b, $a, $bit);
            }
        }
    }

    private function drawFormatBits(int $mask): void
    {
        $data = (0 << 3) | $mask; // مستوى M = 00
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;
        $bit = fn(int $i) => (($bits >> $i) & 1) === 1;
        $s = $this->size;
        for ($i = 0; $i <= 5; $i++) {
            $this->set(8, $i, $bit($i));
        }
        $this->set(8, 7, $bit(6));
        $this->set(8, 8, $bit(7));
        $this->set(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) {
            $this->set(14 - $i, 8, $bit($i));
        }
        for ($i = 0; $i < 8; $i++) {
            $this->set($s - 1 - $i, 8, $bit($i));
        }
        for ($i = 8; $i < 15; $i++) {
            $this->set(8, $s - 15 + $i, $bit($i));
        }
        $this->set(8, $s - 8, true);
    }

    private function drawCodewords(array $data): void
    {
        $s = $this->size;
        $total = count($data) * 8;
        $i = 0;
        for ($right = $s - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $s; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $upward = (($right + 1) & 2) === 0;
                    $y = $upward ? $s - 1 - $vert : $vert;
                    if (!$this->isFunction[$y][$x] && $i < $total) {
                        $this->modules[$y][$x] = (($data[$i >> 3] >> (7 - ($i & 7))) & 1) === 1;
                        $i++;
                    }
                }
            }
        }
    }

    private function applyMask(int $mask): void
    {
        for ($y = 0; $y < $this->size; $y++) {
            for ($x = 0; $x < $this->size; $x++) {
                if ($this->isFunction[$y][$x]) {
                    continue;
                }
                $invert = match ($mask) {
                    0 => ($x + $y) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
                    5 => ($x * $y) % 2 + ($x * $y) % 3 === 0,
                    6 => (($x * $y) % 2 + ($x * $y) % 3) % 2 === 0,
                    default => ((($x + $y) % 2) + ($x * $y) % 3) % 2 === 0,
                };
                if ($invert) {
                    $this->modules[$y][$x] = !$this->modules[$y][$x];
                }
            }
        }
    }

    private function penalty(): int
    {
        $s = $this->size;
        $m = $this->modules;
        $score = 0;
        $lines = [];
        for ($i = 0; $i < $s; $i++) {
            $lines[] = $m[$i];
            $lines[] = array_column($m, $i);
        }
        $p1 = [true, false, true, true, true, false, true, false, false, false, false];
        $p2 = array_reverse($p1);
        foreach ($lines as $line) {
            $run = 1;
            for ($i = 1; $i <= $s; $i++) {
                if ($i < $s && $line[$i] === $line[$i - 1]) {
                    $run++;
                } else {
                    if ($run >= 5) {
                        $score += 3 + $run - 5;
                    }
                    $run = 1;
                }
            }
            for ($i = 0; $i + 11 <= $s; $i++) {
                $seg = array_slice($line, $i, 11);
                if ($seg === $p1 || $seg === $p2) {
                    $score += 40;
                }
            }
        }
        $dark = 0;
        for ($y = 0; $y < $s; $y++) {
            for ($x = 0; $x < $s; $x++) {
                $c = $m[$y][$x];
                $dark += $c ? 1 : 0;
                if ($x < $s - 1 && $y < $s - 1 && $c === $m[$y][$x + 1] && $c === $m[$y + 1][$x] && $c === $m[$y + 1][$x + 1]) {
                    $score += 3;
                }
            }
        }
        $total = $s * $s;
        $k = intdiv(abs($dark * 20 - $total * 10) + $total - 1, $total) - 1;
        return $score + max(0, $k) * 10;
    }

    private function addEccAndInterleave(array $data, int $raw, int $numBlocks, int $eccLen): array
    {
        $numShort = $numBlocks - $raw % $numBlocks;
        $shortLen = intdiv($raw, $numBlocks);
        $divisor = self::rsDivisor($eccLen);
        $blocks = [];
        $k = 0;
        for ($i = 0; $i < $numBlocks; $i++) {
            $len = $shortLen - $eccLen + ($i < $numShort ? 0 : 1);
            $dat = array_slice($data, $k, $len);
            $k += $len;
            $ecc = self::rsRemainder($dat, $divisor);
            if ($i < $numShort) {
                $dat[] = 0;
            }
            $blocks[] = array_merge($dat, $ecc);
        }
        $out = [];
        $blockLen = count($blocks[0]);
        for ($i = 0; $i < $blockLen; $i++) {
            foreach ($blocks as $j => $blk) {
                if ($i !== $shortLen - $eccLen || $j >= $numShort) {
                    $out[] = $blk[$i];
                }
            }
        }
        return $out;
    }

    private static function rsDivisor(int $degree): array
    {
        $result = array_fill(0, $degree, 0);
        $result[$degree - 1] = 1;
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $result[$j] = self::gfMul($result[$j], $root);
                if ($j + 1 < $degree) {
                    $result[$j] ^= $result[$j + 1];
                }
            }
            $root = self::gfMul($root, 0x02);
        }
        return $result;
    }

    private static function rsRemainder(array $data, array $divisor): array
    {
        $result = array_fill(0, count($divisor), 0);
        foreach ($data as $b) {
            $factor = $b ^ array_shift($result);
            $result[] = 0;
            foreach ($divisor as $i => $d) {
                $result[$i] ^= self::gfMul($d, $factor);
            }
        }
        return $result;
    }

    private static function gfMul(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = (($z << 1) ^ (($z >> 7) * 0x11D)) & 0xFF;
            $z ^= (($y >> $i) & 1) * $x;
        }
        return $z;
    }

    /**
     * يرسم الرمز على صورة GD.
     * @param resource|\GdImage $img
     */
    public static function draw($img, string $text, int $x, int $y, int $size, array $dark = [0, 0, 0], array $light = [255, 255, 255], int $quiet = 2): void
    {
        $m = self::matrix($text);
        $n = count($m) + 2 * $quiet;
        $cell = $size / $n;
        $bg = imagecolorallocate($img, ...$light);
        $fg = imagecolorallocate($img, ...$dark);
        imagefilledrectangle($img, $x, $y, $x + $size - 1, $y + $size - 1, $bg);
        foreach ($m as $r => $row) {
            foreach ($row as $c => $on) {
                if ($on) {
                    $x0 = (int) round($x + ($c + $quiet) * $cell);
                    $y0 = (int) round($y + ($r + $quiet) * $cell);
                    $x1 = (int) round($x + ($c + $quiet + 1) * $cell) - 1;
                    $y1 = (int) round($y + ($r + $quiet + 1) * $cell) - 1;
                    imagefilledrectangle($img, $x0, $y0, $x1, $y1, $fg);
                }
            }
        }
    }
}
