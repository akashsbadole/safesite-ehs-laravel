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
}
