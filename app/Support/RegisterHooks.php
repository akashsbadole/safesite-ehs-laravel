<?php

namespace App\Support;

use App\Models\Chemical;
use App\Models\Drill;
use App\Models\EquipmentLog;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class RegisterHooks
{
    public static function equipment(array $data): array
    {
        $data['next_due_on'] = Carbon::parse($data['last_inspected_on'])->addDays((int) $data['interval_days'])->toDateString();

        return $data;
    }

    public static function equipmentInspect(Model $e): string
    {
        $today = now()->toDateString();
        $e->update(['last_inspected_on' => $today, 'next_due_on' => now()->addDays($e->interval_days)->toDateString()]);
        EquipmentLog::create(['equipment_id' => $e->id, 'user_id' => auth()->id(), 'performed_on' => $today, 'result' => 'pass', 'notes' => 'Marked inspected']);

        return 'Inspection recorded. Next due '.$e->next_due_on->format('d M Y').'.';
    }

    public static function workHours(array $data): array
    {
        $data['month'] = Carbon::parse($data['month'])->startOfMonth()->toDateString();

        return $data;
    }

    public static function chemicalExtras(): array
    {
        return ['conflicts' => \App\Services\ChemicalCheck::conflicts(Chemical::with('zone')->get())];
    }

    public static function drillExtras(): array
    {
        $last = Drill::orderByDesc('held_at')->first();
        $days = $last ? (int) $last->held_at->diffInDays(now()) : null;

        return ['last' => $last, 'days' => $days, 'overdue' => $days === null || $days > config('ehs.drill_interval_days')];
    }
}
