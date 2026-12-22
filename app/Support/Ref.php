<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Ref
{
    public static function next(string $prefix, string $table, bool $withYear = true): string
    {
        $n = (int) DB::table($table)->max('id') + 1;

        return $withYear ? sprintf('%s-%s-%04d', $prefix, date('Y'), $n) : sprintf('%s-%04d', $prefix, $n);
    }
}
