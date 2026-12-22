<?php

namespace App\Support;

class Score
{
    private const WEIGHT = ['critical' => 25, 'high' => 14, 'medium' => 7, 'low' => 3];

    public static function fromHazards(array $hazards): int
    {
        if (! $hazards) {
            return 96;
        }
        $penalty = array_sum(array_map(fn ($h) => self::WEIGHT[$h['severity'] ?? 'medium'] ?? 7, $hazards));

        return max(5, min(100, 100 - $penalty));
    }

    public static function risk(int $score, array $hazards): string
    {
        $c = fn ($s) => count(array_filter($hazards, fn ($h) => ($h['severity'] ?? '') === $s));
        if ($c('critical') > 0 || $score < 35) {
            return 'critical';
        }
        if ($score < 60 || $c('high') >= 2) {
            return 'high';
        }

        return $c('high') >= 1 || $score < 80 ? 'medium' : 'low';
    }

    public static function rank(string $sev): int
    {
        return ['low' => 1, 'medium' => 2, 'high' => 3, 'critical' => 4][$sev] ?? 2;
    }
}
