<?php

namespace App\Services;

use Illuminate\Support\Collection;

class ChemicalCheck
{
    private const RULES = [
        ['Flammable', 'Oxidizer', 'Flammables and oxidisers can ignite or explode on contact — separate by a fire wall or at least 6 m'],
        ['Acid', 'Base', 'Acids and bases react violently and exothermically — store in separate bunded areas'],
    ];

    /** @return array<int,array{zone:string,a:string,b:string,reason:string}> */
    public static function conflicts(Collection $chems): array
    {
        $out = [];
        $list = $chems->values();
        for ($i = 0; $i < $list->count(); $i++) {
            for ($j = $i + 1; $j < $list->count(); $j++) {
                $a = $list[$i];
                $b = $list[$j];
                if (! $a->zone_id || $a->zone_id !== $b->zone_id) {
                    continue;
                }
                $ha = $a->hazard_classes ?? [];
                $hb = $b->hazard_classes ?? [];
                $reason = null;
                foreach (self::RULES as [$x, $y, $why]) {
                    if ((in_array($x, $ha) && in_array($y, $hb)) || (in_array($y, $ha) && in_array($x, $hb))) {
                        $reason = $why;
                        break;
                    }
                }
                if (! $reason && in_array('Explosive', $ha) !== in_array('Explosive', $hb)) {
                    $reason = 'Explosives must be stored separately from all other hazardous materials';
                }
                if ($reason) {
                    $out[] = ['zone' => $a->zone?->name ?? '—', 'a' => $a->name, 'b' => $b->name, 'reason' => $reason];
                }
            }
        }

        return $out;
    }
}
