<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

class Expiry
{
    /** @return 'expired'|'soon'|'valid'|null */
    public static function status(CarbonInterface|string|null $date, ?int $soonDays = null): ?string
    {
        if (! $date) {
            return null;
        }
        $d = Carbon::parse($date)->startOfDay();
        $days = (int) now()->startOfDay()->diffInDays($d, false);
        $soon = $soonDays ?? (int) config('ehs.expiry_soon_days', 60);

        return $days < 0 ? 'expired' : ($days <= $soon ? 'soon' : 'valid');
    }

    public static function days(CarbonInterface|string|null $date): ?int
    {
        return $date ? (int) now()->startOfDay()->diffInDays(Carbon::parse($date)->startOfDay(), false) : null;
    }
}
