<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Capa;
use App\Models\Incident;
use App\Services\Kpi;
use App\Support\Ref;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Token-authenticated JSON API for integrations (BI tools, ERP, IoT). Honors the same role matrix as the UI. */
class V1Controller extends Controller
{
    public function kpis()
    {
        $this->allow('view', 'reports');
        $k = Kpi::snapshot();

        return response()->json(['safety' => $k['safety'], 'capa' => collect($k['capa'])->except(['urgent'])->all(), 'inspections' => $k['inspections'], 'permits' => $k['permits'], 'training' => $k['training'], 'equipment' => $k['equipment'], 'compliance' => collect($k['compliance'])->except('items')->all()]);
    }

    public function incidents(Request $r)
    {
        $this->allow('view', 'incidents');
        $q = Incident::latest('occurred_at');
        foreach (['type', 'status', 'severity'] as $f) {
            if ($r->filled($f)) {
                $q->where($f, $r->query($f));
            }
        }

        return response()->json($q->paginate(min(100, (int) $r->query('per_page', 25)))->through(fn ($i) => $i->only(['id', 'reference', 'type', 'severity', 'status', 'title', 'occurred_at', 'is_recordable', 'lost_days', 'zone_id', 'site_id'])));
    }

    public function storeIncident(Request $r)
    {
        $this->allow('create', 'incidents');
        $d = $r->validate(['type' => ['required', Rule::in(array_keys(config('ehs.incident_types')))], 'severity' => ['required', Rule::in(array_keys(config('ehs.severities')))], 'occurred_at' => 'required|date|before_or_equal:now',
            'zone_id' => 'nullable|integer|exists:zones,id', 'title' => 'required|string|max:200', 'description' => 'required|string|max:5000']);
        $i = Incident::create($d + ['reference' => Ref::next('INC', 'incidents'), 'reported_by' => $r->user()->id, 'status' => 'reported', 'is_recordable' => in_array($d['type'], config('ehs.recordable_types'), true)]);

        return response()->json($i->only(['id', 'reference', 'status']), 201);
    }

    public function capas(Request $r)
    {
        $this->allow('view', 'capas');
        $q = Capa::latest();
        foreach (['status', 'severity', 'assigned_to'] as $f) {
            if ($r->filled($f)) {
                $q->where($f, $r->query($f));
            }
        }

        return response()->json($q->paginate(min(100, (int) $r->query('per_page', 25)))->through(fn ($c) => $c->only(['id', 'reference', 'title', 'severity', 'status', 'due_date', 'assigned_to', 'zone_id', 'site_id'])));
    }

    public function capaStatus(Request $r, int $id)
    {
        $this->allow('update', 'capas');
        $capa = Capa::findOrFail($id);
        $d = $r->validate(['status' => ['required', Rule::in(['open', 'in_progress'])]]);   // verification/closure stays a human, in-app step
        $capa->update($d);

        return response()->json($capa->only(['id', 'reference', 'status']));
    }
}
