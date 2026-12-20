<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class WorkspaceTime
{
    public static function local(CarbonInterface $at): CarbonImmutable
    {
        return CarbonImmutable::instance($at)->setTimezone(config('timebank.timezone'));
    }

    public static function format(?CarbonInterface $at, string $format = 'd M Y H:i T'): ?string
    {
        return $at ? self::local($at)->format($format) : null;
    }

    public static function utcDayStart(string $date): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $date, config('timebank.timezone'))->utc();
    }
}
