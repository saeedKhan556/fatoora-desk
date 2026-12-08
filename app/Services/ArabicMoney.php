<?php

namespace App\Services;

class ArabicMoney
{
    // 1-10: masculine (used with masculine nouns such as ريال) and feminine (هللة)
    private const UNITS = [
        'm' => [1 => 'واحد', 2 => 'اثنان', 3 => 'ثلاثة', 4 => 'أربعة', 5 => 'خمسة', 6 => 'ستة', 7 => 'سبعة', 8 => 'ثمانية', 9 => 'تسعة', 10 => 'عشرة'],
        'f' => [1 => 'إحدى', 2 => 'اثنتان', 3 => 'ثلاث', 4 => 'أربع', 5 => 'خمس', 6 => 'ست', 7 => 'سبع', 8 => 'ثماني', 9 => 'تسع', 10 => 'عشر'],
    ];

    // 11-19
    private const TEENS = [
        'm' => [11 => 'أحد عشر', 12 => 'اثنا عشر', 13 => 'ثلاثة عشر', 14 => 'أربعة عشر', 15 => 'خمسة عشر', 16 => 'ستة عشر', 17 => 'سبعة عشر', 18 => 'ثمانية عشر', 19 => 'تسعة عشر'],
        'f' => [11 => 'إحدى عشرة', 12 => 'اثنتا عشرة', 13 => 'ثلاث عشرة', 14 => 'أربع عشرة', 15 => 'خمس عشرة', 16 => 'ست عشرة', 17 => 'سبع عشرة', 18 => 'ثماني عشرة', 19 => 'تسع عشرة'],
    ];

    private const TENS = [2 => 'عشرون', 3 => 'ثلاثون', 4 => 'أربعون', 5 => 'خمسون', 6 => 'ستون', 7 => 'سبعون', 8 => 'ثمانون', 9 => 'تسعون'];

    private const HUNDREDS = [1 => 'مائة', 2 => 'مائتان', 3 => 'ثلاثمائة', 4 => 'أربعمائة', 5 => 'خمسمائة', 6 => 'ستمائة', 7 => 'سبعمائة', 8 => 'ثمانمائة', 9 => 'تسعمائة'];

    // [singular, dual, plural (3-10), accusative singular (11-99)]
    private const SCALES = [
        1000          => ['ألف', 'ألفان', 'آلاف', 'ألفاً'],
        1000000       => ['مليون', 'مليونان', 'ملايين', 'مليوناً'],
        1000000000    => ['مليار', 'ملياران', 'مليارات', 'ملياراً'],
    ];

    // Noun forms: [singular, dual, plural, accusative, "one" form]
    private const RIYAL  = ['ريال سعودي', 'ريالان سعوديان', 'ريالات سعودية', 'ريالاً سعودياً', 'ريال سعودي واحد'];
    private const HALALA = ['هللة', 'هللتان', 'هللات', 'هللة', 'هللة واحدة'];

    /** Amount (e.g. "39065.50") -> "فقط ... لا غير" */
    public static function sar(float|int|string $amount): string
    {
        $cents = (int) round(((float) $amount) * 100);

        if ($cents <= 0 || $cents >= 1_000_000_000_000 * 100) {
            return '';
        }

        $riyals = intdiv($cents, 100);
        $halalas = $cents % 100;

        $parts = [];
        if ($riyals > 0) {
            $parts[] = self::count($riyals, self::RIYAL, 'm');
        }
        if ($halalas > 0) {
            $parts[] = self::count($halalas, self::HALALA, 'f');
        }

        return 'فقط ' . implode(' و', $parts) . ' لا غير';
    }

    /** A whole count with its noun, e.g. 1500 + riyal -> "ألف وخمسمائة ريال سعودي" */
    private static function count(int $n, array $noun, string $g): string
    {
        $u = $n % 1000;
        $segments = [];

        foreach ([1000000000, 1000000, 1000] as $scale) {
            $group = intdiv($n, $scale) % 1000;
            if ($group > 0) {
                // the last number before the noun uses the plain singular: "أحد عشر ألف ريال"
                $isLast = $u === 0 && $n % $scale === 0;
                $segments[] = self::scalePhrase($group, self::SCALES[$scale], $isLast);
            }
        }

        if ($u > 0) {
            $segments[] = self::nounPhrase($u, $noun, $g);
        } else {
            $segments[count($segments) - 1] .= ' ' . $noun[0];
        }

        return implode(' و', $segments);
    }

    /** 1-999 followed by a noun (the noun form depends on the number) */
    private static function nounPhrase(int $u, array $noun, string $g): string
    {
        if ($u === 1) {
            return $noun[4];
        }
        if ($u === 2) {
            return $noun[1];
        }
        if ($u <= 10) {
            return self::words($u, $g) . ' ' . $noun[2];
        }
        if ($u <= 99) {
            return self::words($u, $g) . ' ' . $noun[3];
        }

        $r = $u % 100;
        $h = $u - $r;

        if ($r === 0) {
            $hundreds = $u === 200 ? 'مائتا' : self::words($u, $g);
            return $hundreds . ' ' . $noun[0];
        }
        if ($r <= 2) {
            return self::words($h, $g) . ' و' . self::nounPhrase($r, $noun, $g);
        }
        if ($r <= 10) {
            return self::words($u, $g) . ' ' . $noun[2];
        }

        return self::words($u, $g) . ' ' . $noun[3];
    }

    /** 1-999 followed by a scale word: thousand / million / billion */
    private static function scalePhrase(int $g, array $names, bool $final = false): string
    {
        if ($g === 1) {
            return $names[0];
        }
        if ($g === 2) {
            return $names[1];
        }
        if ($g <= 10) {
            return self::words($g, 'm') . ' ' . $names[2];
        }
        if ($g <= 99) {
            return self::words($g, 'm') . ' ' . $names[$final ? 0 : 3];
        }

        $r = $g % 100;
        $h = $g - $r;
        $hundreds = $h === 200 ? 'مائتا' : self::words($h, 'm');

        if ($r === 0) {
            return $hundreds . ' ' . $names[0];
        }
        if ($r <= 2) {
            return $hundreds . ' ' . $names[0] . ' و' . self::scalePhrase($r, $names, $final);
        }
        if ($r <= 10) {
            return $hundreds . ' ' . $names[0] . ' و' . self::scalePhrase($r, $names, $final);
        }

        return self::words($g, 'm') . ' ' . $names[$final ? 0 : 3];
    }

    /** 1-999 as words, in masculine ('m') or feminine ('f') form */
    private static function words(int $n, string $g): string
    {
        $parts = [];
        $h = intdiv($n, 100);
        $r = $n % 100;

        if ($h > 0) {
            $parts[] = self::HUNDREDS[$h];
        }

        if ($r >= 1 && $r <= 10) {
            $parts[] = self::UNITS[$g][$r];
        } elseif ($r >= 11 && $r <= 19) {
            $parts[] = self::TEENS[$g][$r];
        } elseif ($r >= 20) {
            $unit = $r % 10;
            $tens = self::TENS[intdiv($r, 10)];
            $parts[] = $unit === 0 ? $tens : self::UNITS[$g][$unit] . ' و' . $tens;
        }

        return implode(' و', $parts);
    }
}