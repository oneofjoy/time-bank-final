<?php

namespace App\Support;

class TimeCredits
{
    public static function format(?int $minutes): string
    {
        if ($minutes === null) {
            return '—';
        }

        $hundredths = intdiv(abs($minutes) * 100 + 30, 60);
        $fraction = rtrim(str_pad((string) ($hundredths % 100), 2, '0', STR_PAD_LEFT), '0');

        return ($minutes < 0 ? '-' : '').intdiv($hundredths, 100).($fraction === '' ? '' : '.'.$fraction);
    }

    public static function duration(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $remainder = $minutes % 60;

        return match (true) {
            $hours === 0 => $remainder.' min',
            $remainder === 0 => $hours.' h',
            default => $hours.' h '.$remainder.' min',
        };
    }

    public static function change(int $minutes): string
    {
        return $minutes > 0 ? '+'.self::format($minutes) : self::format($minutes);
    }
}
