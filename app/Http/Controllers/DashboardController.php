<?php

namespace App\Http\Controllers;

use App\Models\AiInspection;
use App\Models\Incident;
use App\Models\Permit;
use App\Services\Ai\Insights;
use App\Services\Kpi;

class DashboardController extends Controller
{
    public function index()
    {
        $k = Kpi::snapshot();

        return view('dashboard.index', [
            'k' => $k,
            'insights' => Insights::heuristic($k),
            'recentIncidents' => Incident::with('zone')->latest('occurred_at')->limit(6)->get(),
            'recentAi' => AiInspection::with('zone', 'user')->latest()->limit(5)->get(),
            'livePermits' => Permit::with('zone')->whereIn('status', ['active', 'approved', 'pending'])->orderBy('valid_from')->limit(5)->get(),
        ]);
    }
}
