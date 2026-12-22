<?php

namespace App\Http\Controllers;

use App\Models\Capa;
use App\Models\Incident;
use App\Models\Inspection;
use App\Models\Observation;
use App\Models\Permit;
use App\Services\Kpi;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $r)
    {
        $this->allow('view', 'reports');
        $d = $r->validate(['from' => 'nullable|date', 'to' => 'nullable|date']);
        $from = Carbon::parse($d['from'] ?? now()->subDays(29))->startOfDay();
        $to = Carbon::parse($d['to'] ?? now())->endOfDay();
        if ($to->lt($from)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }
        $inc = Incident::with('zone')->whereBetween('occurred_at', [$from, $to])->orderBy('occurred_at')->get();

        return view('reports.index', [
            'from' => $from, 'to' => $to, 'k' => Kpi::snapshot(), 'incidents' => $inc, 'byType' => $inc->groupBy('type')->map->count(),
            'bySeverity' => $inc->groupBy('severity')->map->count(),
            'capaOpened' => Capa::whereBetween('created_at', [$from, $to])->count(), 'capaClosed' => Capa::whereBetween('verified_at', [$from, $to])->count(),
            'inspections' => Inspection::where('status', 'completed')->whereBetween('completed_at', [$from, $to])->get(),
            'observations' => Observation::whereBetween('observed_at', [$from, $to])->get(), 'permits' => Permit::whereBetween('valid_from', [$from, $to])->get(),
        ]);
    }

    public function shiftAudit(Request $r)
    {
        $this->allow('view', 'reports');
        $date = Carbon::parse($r->query('date', now()->toDateString()))->startOfDay();
        $k = Kpi::snapshot();
        $data = [
            'date' => $date,
            'k' => $k,
            'incidents' => Incident::with('zone', 'reporter')->whereDate('occurred_at', $date)->latest('occurred_at')->get(),
            'permits' => Permit::with('zone', 'requester')->whereDate('valid_from', '<=', $date)->whereDate('valid_to', '>=', $date)->get(),
            'inspections' => Inspection::with('template', 'zone', 'inspector')->whereDate('started_at', $date)->latest('started_at')->get(),
            'capas' => Capa::with('zone', 'assignee')->where('status', '!=', 'closed')->whereIn('severity', ['critical', 'high'])->orderBy('due_date')->get(),
        ];

        if ($r->boolean('download')) {
            return response()->view('reports.shift-audit', $data)
                ->header('Content-Type', 'text/html; charset=UTF-8')
                ->header('Content-Disposition', 'attachment; filename="shift-safety-audit-'.$date->toDateString().'.html"');
        }

        return view('reports.shift-audit', $data);
    }
}
