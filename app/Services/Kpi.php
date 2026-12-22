<?php

namespace App\Services;

use App\Models\AiInspection;
use App\Models\Capa;
use App\Models\Chemical;
use App\Models\ComplianceItem;
use App\Models\Drill;
use App\Models\Equipment;
use App\Models\Incident;
use App\Models\Inspection;
use App\Models\InspectionSchedule;
use App\Models\Observation;
use App\Models\Permit;
use App\Models\RiskAssessment;
use App\Models\WorkHour;
use App\Models\Zone;
use App\Support\Expiry;
use Carbon\Carbon;

/** Single source of truth for every safety KPI (dashboard, reports, API, AI context). */
class Kpi
{
    public static function snapshot(): array
    {
        $since12 = now()->subMonths(12)->startOfMonth();
        $hours = (float) WorkHour::where('month', '>=', $since12)->sum('hours');
        $inc12 = Incident::where('occurred_at', '>=', $since12)->get();
        $rec = $inc12->where('is_recordable', true)->count();
        $lti = $inc12->where('type', 'lost_time')->count();
        $lostDays = (int) $inc12->sum('lost_days');
        $lastLti = Incident::where('type', 'lost_time')->max('occurred_at');

        $openCapas = Capa::open()->with(['zone', 'assignee'])->get();
        $closed = Capa::where('status', 'closed')->whereNotNull('completed_at')->get();
        $closed90 = $closed->where('completed_at', '>=', now()->subDays(90));
        $onTime = $closed90->filter(fn ($c) => $c->completed_at->startOfDay()->lte($c->due_date))->count();

        $equipment = Equipment::all();
        $comp = ComplianceItem::all();
        $chemConflicts = ChemicalCheck::conflicts(Chemical::with('zone')->get());
        $chemSds = Chemical::whereNotNull('sds_review_due')->get()->filter(fn ($c) => Expiry::status($c->sds_review_due, 30) !== 'valid');
        $lastDrill = Drill::orderByDesc('held_at')->first();
        $drillDays = $lastDrill ? (int) $lastDrill->held_at->diffInDays(now()) : null;
        $risks = RiskAssessment::with('steps')->get()->filter(fn ($r) => $r->topResidual() >= 10 || $r->review_date->lt(now()->startOfDay()));
        $permits = Permit::all();
        $insp30 = Inspection::where('status', 'completed')->where('completed_at', '>=', now()->subDays(30))->get();
        $inspStarted30 = Inspection::where('started_at', '>=', now()->subDays(30))->count();
        $inspCompleted30 = (int) $insp30->count();
        $ai30 = AiInspection::where('created_at', '>=', now()->subDays(30))->get();
        $obs30 = Observation::where('observed_at', '>=', now()->subDays(30))->get();
        $gaps = TrainingService::gaps();

        $months = collect(range(11, 0))->map(fn ($i) => now()->subMonths($i)->startOfMonth());
        $trend = [
            'labels' => $months->map->format('M')->all(),
            'incidents' => $months->map(fn ($m) => $inc12->filter(fn ($i) => $i->occurred_at->isSameMonth($m) && $i->occurred_at->isSameYear($m))->count())->all(),
            'near_miss' => $months->map(fn ($m) => $inc12->filter(fn ($i) => $i->type === 'near_miss' && $i->occurred_at->isSameMonth($m) && $i->occurred_at->isSameYear($m))->count())->all(),
        ];

        $zones = Zone::orderBy('name')->get()->map(function ($z) use ($openCapas, $ai30) {
            $o = $openCapas->where('zone_id', $z->id);
            $scores = AiInspection::where('zone_id', $z->id)->pluck('overall_score');

            return ['zone' => $z->name, 'open' => $o->count(), 'critical' => $o->where('severity', 'critical')->count(), 'high' => $o->where('severity', 'high')->count(),
                'medium' => $o->where('severity', 'medium')->count(), 'low' => $o->where('severity', 'low')->count(), 'score' => $scores->count() ? (int) round($scores->avg()) : null];
        })->filter(fn ($z) => $z['open'] || $z['score'] !== null)->values();

        return [
            'safety' => [
                'hours' => $hours, 'recordables' => $rec, 'lti' => $lti, 'lost_days' => $lostDays,
                'trir' => $hours > 0 ? round($rec * 200000 / $hours, 2) : null,
                'ltifr' => $hours > 0 ? round($lti * 1000000 / $hours, 2) : null,
                'severity_rate' => $hours > 0 ? round($lostDays * 200000 / $hours, 2) : null,
                'days_since_lti' => $lastLti ? (int) Carbon::parse($lastLti)->diffInDays(now()) : null,
                'near_miss' => $inc12->where('type', 'near_miss')->count(),
                'injuries' => $inc12->whereIn('type', ['first_aid', 'medical_treatment', 'lost_time'])->count(),
                'open_investigations' => Incident::whereIn('status', ['reported', 'investigating', 'actions'])->count(),
            ],
            'capa' => [
                'open' => $openCapas->count(), 'overdue' => $openCapas->filter->isOverdue()->count(),
                'critical_open' => $openCapas->where('severity', 'critical')->count(),
                'on_time_pct' => $closed90->count() ? (int) round($onTime / $closed90->count() * 100) : null,
                'avg_close_days' => $closed->count() ? (int) round($closed->avg(fn ($c) => $c->created_at->diffInDays($c->completed_at))) : null,
                'urgent' => $openCapas->whereIn('severity', ['critical', 'high'])->sortBy('due_date')->take(6)->values(),
                'by_category' => $openCapas->groupBy('category')->map->count()->sortDesc()->all(),
            ],
            'inspections' => [
                'done_30' => $inspCompleted30,
                'started_30' => $inspStarted30,
                'completion_pct' => $inspStarted30 > 0 ? (int) round($inspCompleted30 / $inspStarted30 * 100) : null,
                'avg_score' => $insp30->count() ? (int) round($insp30->avg('score')) : null,
                'schedules_overdue' => InspectionSchedule::where('is_active', true)->whereDate('next_due', '<', now()->toDateString())->count(),
                'ai_30' => $ai30->count(), 'ai_avg' => $ai30->count() ? (int) round($ai30->avg('overall_score')) : null,
            ],
            'permits' => ['active' => $permits->where('status', 'active')->count(), 'pending' => $permits->where('status', 'pending')->count(), 'expired' => $permits->filter->isExpired()->count()],
            'training' => ['pct' => TrainingService::compliancePct(), 'gaps' => $gaps->count(), 'expired' => $gaps->whereIn('status', ['missing', 'expired'])->count()],
            'equipment' => [
                'overdue' => $equipment->filter(fn ($e) => Expiry::status($e->next_due_on, 30) === 'expired')->count(),
                'soon' => $equipment->filter(fn ($e) => Expiry::status($e->next_due_on, 30) === 'soon')->count(),
                'low_stock' => $equipment->filter->isLowStock()->count(),
            ],
            'compliance' => [
                'expired' => $comp->filter(fn ($c) => Expiry::status($c->expires_on) === 'expired')->count(),
                'soon' => $comp->filter(fn ($c) => Expiry::status($c->expires_on) === 'soon')->count(),
                'items' => $comp->filter(fn ($c) => Expiry::status($c->expires_on) !== 'valid')->sortBy('expires_on')->values(),
            ],
            'chemicals' => ['conflicts' => $chemConflicts, 'sds_due' => $chemSds->count()],
            'drills' => ['last' => $lastDrill, 'days' => $drillDays, 'overdue' => $drillDays === null || $drillDays > config('ehs.drill_interval_days')],
            'risk' => ['attention' => $risks->values()],
            'observations' => ['safe_30' => $obs30->whereIn('type', ['safe', 'positive'])->count(), 'unsafe_30' => $obs30->where('type', 'unsafe')->count()],
            'trend' => $trend,
            'zones' => $zones,
        ];
    }
}
