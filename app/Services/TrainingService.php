<?php

namespace App\Services;

use App\Models\Course;
use App\Models\TrainingRecord;
use App\Models\User;
use App\Support\Expiry;
use Illuminate\Support\Collection;

class TrainingService
{
    public static function cell(?TrainingRecord $r, bool $required): ?string
    {
        if (! $r) {
            return $required ? 'missing' : null;
        }

        return Expiry::status($r->expires_on, 60);
    }

    /** @return array{users:Collection,courses:Collection,cells:array<int,array<int,array>>} */
    public static function matrix(): array
    {
        $courses = Course::orderBy('name')->get();
        $users = User::where('is_active', true)->with('requirements')->orderBy('name')->get();
        $records = TrainingRecord::with('course')->get()->groupBy(fn ($r) => $r->user_id.'-'.$r->course_id);
        $cells = [];
        foreach ($users as $u) {
            $req = $u->requirements->pluck('id')->all();
            foreach ($courses as $c) {
                $r = ($records[$u->id.'-'.$c->id] ?? collect())->sortByDesc('completed_on')->first();
                $cells[$u->id][$c->id] = ['status' => self::cell($r, in_array($c->id, $req)), 'record' => $r, 'required' => in_array($c->id, $req)];
            }
        }

        return compact('users', 'courses', 'cells');
    }

    /** Required courses that are missing, expired or expiring. */
    public static function gaps(): Collection
    {
        $m = self::matrix();
        $out = collect();
        foreach ($m['users'] as $u) {
            foreach ($m['courses'] as $c) {
                $cell = $m['cells'][$u->id][$c->id];
                if ($cell['required'] && in_array($cell['status'], ['missing', 'expired', 'soon'], true)) {
                    $out->push(['user' => $u, 'course' => $c, 'status' => $cell['status'], 'record' => $cell['record']]);
                }
            }
        }

        return $out;
    }

    public static function compliancePct(): ?int
    {
        $m = self::matrix();
        $req = 0;
        $ok = 0;
        foreach ($m['cells'] as $row) {
            foreach ($row as $cell) {
                if ($cell['required']) {
                    $req++;
                    $ok += in_array($cell['status'], ['valid', 'soon'], true) ? 1 : 0;
                }
            }
        }

        return $req ? (int) round($ok / $req * 100) : null;
    }
}
