<?php
/**
 * تشكيل الحروف العربية لمكتبة GD.
 * GD لا تدعم وصل الحروف ولا اتجاه اليمين لليسار، لذلك نحوّل كل حرف إلى شكله
 * (منفرد/أول/وسط/آخر) من نطاق Presentation Forms، ثم نرتّب النص بصرياً.
 */
final class ArabicShaper
{
    /** [منفرد, آخر, أول, وسط] — 0 يعني أن الحرف لا يتصل بما بعده */
    private const FORMS = [
        0x0621 => [0x0621, 0, 0, 0],
        0x0622 => [0x0622, 0xFE82, 0, 0],
        0x0623 => [0x0623, 0xFE84, 0, 0],
        0x0624 => [0x0624, 0xFE86, 0, 0],
        0x0625 => [0x0625, 0xFE88, 0, 0],
        0x0626 => [0x0626, 0xFE8A, 0xFE8B, 0xFE8C],
        0x0627 => [0x0627, 0xFE8E, 0, 0],
        0x0628 => [0x0628, 0xFE90, 0xFE91, 0xFE92],
        0x0629 => [0x0629, 0xFE94, 0, 0],
        0x062A => [0x062A, 0xFE96, 0xFE97, 0xFE98],
        0x062B => [0x062B, 0xFE9A, 0xFE9B, 0xFE9C],
        0x062C => [0x062C, 0xFE9E, 0xFE9F, 0xFEA0],
        0x062D => [0x062D, 0xFEA2, 0xFEA3, 0xFEA4],
        0x062E => [0x062E, 0xFEA6, 0xFEA7, 0xFEA8],
        0x062F => [0x062F, 0xFEAA, 0, 0],
        0x0630 => [0x0630, 0xFEAC, 0, 0],
        0x0631 => [0x0631, 0xFEAE, 0, 0],
        0x0632 => [0x0632, 0xFEB0, 0, 0],
        0x0633 => [0x0633, 0xFEB2, 0xFEB3, 0xFEB4],
        0x0634 => [0x0634, 0xFEB6, 0xFEB7, 0xFEB8],
        0x0635 => [0x0635, 0xFEBA, 0xFEBB, 0xFEBC],
        0x0636 => [0x0636, 0xFEBE, 0xFEBF, 0xFEC0],
        0x0637 => [0x0637, 0xFEC2, 0xFEC3, 0xFEC4],
        0x0638 => [0x0638, 0xFEC6, 0xFEC7, 0xFEC8],
        0x0639 => [0x0639, 0xFECA, 0xFECB, 0xFECC],
        0x063A => [0x063A, 0xFECE, 0xFECF, 0xFED0],
        0x0640 => [0x0640, 0x0640, 0x0640, 0x0640],
        0x0641 => [0x0641, 0xFED2, 0xFED3, 0xFED4],
        0x0642 => [0x0642, 0xFED6, 0xFED7, 0xFED8],
        0x0643 => [0x0643, 0xFEDA, 0xFEDB, 0xFEDC],
        0x0644 => [0x0644, 0xFEDE, 0xFEDF, 0xFEE0],
        0x0645 => [0x0645, 0xFEE2, 0xFEE3, 0xFEE4],
        0x0646 => [0x0646, 0xFEE6, 0xFEE7, 0xFEE8],
        0x0647 => [0x0647, 0xFEEA, 0xFEEB, 0xFEEC],
        0x0648 => [0x0648, 0xFEEE, 0, 0],
        0x0649 => [0x0649, 0xFEF0, 0, 0],
        0x064A => [0x064A, 0xFEF2, 0xFEF3, 0xFEF4],
        0x067E => [0x067E, 0xFB57, 0xFB58, 0xFB59], // پ
        0x0686 => [0x0686, 0xFB7B, 0xFB7C, 0xFB7D], // چ
        0x0698 => [0x0698, 0xFB8B, 0, 0],           // ژ
        0x06A4 => [0x06A4, 0xFB6B, 0xFB6C, 0xFB6D], // ڤ
        0x06A9 => [0x06A9, 0xFB8F, 0xFB90, 0xFB91], // ک
        0x06AF => [0x06AF, 0xFB93, 0xFB94, 0xFB95], // گ
        0x06CC => [0x06CC, 0xFBFD, 0xFBFE, 0xFBFF], // ی
    ];

    /** لام + ألف => [منفرد, آخر] */
    private const LAM_ALEF = [
        0x0622 => [0xFEF5, 0xFEF6],
        0x0623 => [0xFEF7, 0xFEF8],
        0x0625 => [0xFEF9, 0xFEFA],
        0x0627 => [0xFEFB, 0xFEFC],
    ];

    private const MIRROR = ['(' => ')', ')' => '(', '[' => ']', ']' => '[', '{' => '}', '}' => '{', '<' => '>', '>' => '<', '«' => '»', '»' => '«'];

    private static function isTransparent(int $c): bool
    {
        return ($c >= 0x064B && $c <= 0x065F) || $c === 0x0670 || ($c >= 0x0610 && $c <= 0x061A) || ($c >= 0x06D6 && $c <= 0x06ED);
    }

    private static function joinsNext(?int $c): bool
    {
        return $c !== null && isset(self::FORMS[$c]) && self::FORMS[$c][2] !== 0;
    }

    private static function joinsPrev(?int $c): bool
    {
        return $c !== null && isset(self::FORMS[$c]) && self::FORMS[$c][1] !== 0;
    }

    /** وصل الحروف — يعيد مصفوفة نقاط ترميز بالترتيب المنطقي */
    public static function shape(string $text): array
    {
        $chars = array_map('mb_ord', mb_str_split($text));
        $n = count($chars);
        $out = [];
        $skip = [];

        $prevIdx = function (int $i) use ($chars, &$skip) {
            for ($k = $i - 1; $k >= 0; $k--) {
                if (!self::isTransparent($chars[$k])) {
                    return $k;
                }
            }
            return null;
        };
        $nextIdx = function (int $i) use ($chars, $n) {
            for ($k = $i + 1; $k < $n; $k++) {
                if (!self::isTransparent($chars[$k])) {
                    return $k;
                }
            }
            return null;
        };

        for ($i = 0; $i < $n; $i++) {
            if (isset($skip[$i])) {
                continue;
            }
            $c = $chars[$i];
            if (self::isTransparent($c)) {
                continue; // نحذف الحركات لأن GD لا تضعها بالمكان الصحيح
            }
            if (!isset(self::FORMS[$c])) {
                $out[] = $c;
                continue;
            }
            $p = $prevIdx($i);
            $prevChar = $p !== null ? $chars[$p] : null;
            // الحرف السابق إذا كان ألفاً مستهلكاً بلام-ألف فهو لا يتصل بما بعده أصلاً
            $joinPrev = self::joinsNext($prevChar);

            if ($c === 0x0644) {
                $nx = $nextIdx($i);
                if ($nx !== null && isset(self::LAM_ALEF[$chars[$nx]])) {
                    $out[] = self::LAM_ALEF[$chars[$nx]][$joinPrev ? 1 : 0];
                    $skip[$nx] = true;
                    continue;
                }
            }

            $nx = $nextIdx($i);
            $nextChar = $nx !== null ? $chars[$nx] : null;
            $joinNext = self::joinsNext($c) && self::joinsPrev($nextChar);

            $f = self::FORMS[$c];
            if ($joinPrev && $joinNext) {
                $out[] = $f[3];
            } elseif ($joinPrev) {
                $out[] = $f[1] ?: $f[0];
            } elseif ($joinNext) {
                $out[] = $f[2];
            } else {
                $out[] = $f[0];
            }
        }
        return $out;
    }

    private static function isRtl(int $c): bool
    {
        return ($c >= 0x0590 && $c <= 0x08FF && !($c >= 0x0660 && $c <= 0x0669) && !($c >= 0x06F0 && $c <= 0x06F9))
            || ($c >= 0xFB1D && $c <= 0xFDFF) || ($c >= 0xFE70 && $c <= 0xFEFF);
    }

    private static function isLtr(int $c): bool
    {
        if (self::isRtl($c)) {
            return false;
        }
        $ch = mb_chr($c);
        return (bool) preg_match('/[\p{L}\p{N}]/u', $ch);
    }

    /** تحويل النص إلى ترتيب بصري جاهز للرسم بـ imagettftext */
    public static function visual(string $text): string
    {
        $shaped = self::shape($text);
        $hasRtl = false;
        foreach ($shaped as $c) {
            if (self::isRtl($c)) {
                $hasRtl = true;
                break;
            }
        }
        if (!$hasRtl) {
            return implode('', array_map('mb_chr', $shaped));
        }

        // تحديد نوع كل حرف: R / L / N
        $types = array_map(fn($c) => self::isRtl($c) ? 'R' : (self::isLtr($c) ? 'L' : 'N'), $shaped);
        $n = count($shaped);
        // المحايد بين حرفين لاتينيين يصبح لاتينياً، وإلا يأخذ الاتجاه الأساسي (يمين)
        for ($i = 0; $i < $n; $i++) {
            if ($types[$i] !== 'N') {
                continue;
            }
            $j = $i;
            while ($j < $n && $types[$j] === 'N') {
                $j++;
            }
            $before = $i > 0 ? $types[$i - 1] : 'R';
            $after = $j < $n ? $types[$j] : 'R';
            $resolved = ($before === 'L' && $after === 'L') ? 'L' : 'R';
            for ($k = $i; $k < $j; $k++) {
                $types[$k] = $resolved;
            }
            $i = $j - 1;
        }

        // تقسيم إلى مقاطع
        $runs = [];
        foreach ($shaped as $i => $c) {
            $t = $types[$i];
            if (!$runs || end($runs)['t'] !== $t) {
                $runs[] = ['t' => $t, 'c' => []];
            }
            $runs[count($runs) - 1]['c'][] = $c;
        }
        $runs = array_reverse($runs);
        $out = '';
        foreach ($runs as $run) {
            $chars = $run['t'] === 'R' ? array_reverse($run['c']) : $run['c'];
            foreach ($chars as $c) {
                $ch = mb_chr($c);
                $out .= $run['t'] === 'R' ? (self::MIRROR[$ch] ?? $ch) : $ch;
            }
        }
        return $out;
    }
}
