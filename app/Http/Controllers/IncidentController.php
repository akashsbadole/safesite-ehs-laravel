<?php

namespace App\Http\Controllers;

use App\Models\Capa;
use App\Models\Incident;
use App\Models\User;
use App\Models\Zone;
use App\Services\Notifier;
use App\Support\Ref;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IncidentController extends Controller
{
    public function index(Request $r)
    {
        $this->allow('view', 'incidents');
        $q = Incident::with('zone', 'reporter')->latest('occurred_at');
        foreach (['type', 'status', 'severity', 'zone_id'] as $f) {
            if ($r->filled($f)) {
                $q->where($f, $r->query($f));
            }
        }
        if ($s = trim((string) $r->query('q'))) {
            $q->where(fn ($w) => $w->where('title', 'like', "%$s%")->orWhere('reference', 'like', "%$s%")->orWhere('description', 'like', "%$s%"));
        }
        if ($r->query('export') === 'csv') {
            $this->allow('export', 'incidents');

            return response()->streamDownload(function () use ($q) {
                $h = fopen('php://output', 'w');
                fputcsv($h, ['Reference', 'Date', 'Type', 'Severity', 'Status', 'Zone', 'Title', 'Recordable', 'Lost days', 'Root cause']);
                foreach ($q->get() as $i) {
                    fputcsv($h, [$i->reference, $i->occurred_at->format('Y-m-d H:i'), $i->typeLabel(), $i->severity, $i->status, $i->zone?->name, $i->title, $i->is_recordable ? 'Yes' : 'No', $i->lost_days, $i->root_cause]);
                }
                fclose($h);
            }, 'incidents-'.date('Ymd').'.csv', ['Content-Type' => 'text/csv']);
        }

        return view('incidents.index', ['items' => $q->paginate(20)->withQueryString(), 'zones' => Zone::orderBy('name')->pluck('name', 'id')]);
    }

    public function create()
    {
        $this->allow('create', 'incidents');

        return view('incidents.form', ['item' => null, 'zones' => Zone::orderBy('name')->pluck('name', 'id')]);
    }

    private function rules(): array
    {
        return [
            'type' => ['required', Rule::in(array_keys(config('ehs.incident_types')))], 'severity' => ['required', Rule::in(array_keys(config('ehs.severities')))],
            'occurred_at' => 'required|date|before_or_equal:now', 'zone_id' => 'nullable|integer|exists:zones,id', 'title' => 'required|string|max:200',
            'description' => 'required|string|max:5000', 'immediate_action' => 'nullable|string|max:3000', 'injured_person' => 'nullable|string|max:150',
            'body_part' => 'nullable|string|max:100', 'lost_days' => 'nullable|integer|min:0|max:3650', 'witnesses' => 'nullable|string|max:2000',
        ];
    }

    public function store(Request $r)
    {
        $this->allow('create', 'incidents');
        $d = $r->validate($this->rules() + ['raise_capa' => 'nullable|boolean']);
        if (in_array($d['type'], ['first_aid', 'medical_treatment', 'lost_time'], true) && empty($d['injured_person'])) {
            return back()->withInput()->withErrors(['injured_person' => 'Enter the injured person for injury incidents.']);
        }
        $inc = Incident::create(collect($d)->except('raise_capa')->all() + [
            'reference' => Ref::next('INC', 'incidents'), 'reported_by' => $r->user()->id, 'status' => 'reported', 'lost_days' => $d['lost_days'] ?? 0,
            'is_recordable' => in_array($d['type'], config('ehs.recordable_types'), true),
        ]);
        if ($r->boolean('raise_capa')) {
            $this->makeCapa($inc, ['title' => 'Corrective action: '.$inc->title, 'severity' => $inc->severity, 'actions' => []], $r->user());
        }
        if (in_array($inc->severity, ['high', 'critical'], true) || $inc->type === 'lost_time') {
            Notifier::send(Notifier::managers(), "{$inc->severity} incident reported: {$inc->reference}", $inc->title, route('incidents.show', $inc, false));
        }

        return redirect()->route('incidents.show', $inc)->with('status', 'Incident '.$inc->reference.' reported.');
    }

    public function show(Incident $incident)
    {
        $this->allow('view', 'incidents');

        return view('incidents.show', ['i' => $incident->load('zone', 'reporter', 'investigator', 'capas.assignee'), 'users' => User::where('is_active', true)->orderBy('name')->pluck('name', 'id')]);
    }

    public function edit(Incident $incident)
    {
        $this->allow('update', 'incidents');

        return view('incidents.form', ['item' => $incident, 'zones' => Zone::orderBy('name')->pluck('name', 'id')]);
    }

    public function update(Request $r, Incident $incident)
    {
        $this->allow('update', 'incidents');
        $d = $r->validate($this->rules());
        $incident->update($d + ['is_recordable' => in_array($d['type'], config('ehs.recordable_types'), true), 'lost_days' => $d['lost_days'] ?? 0]);

        return redirect()->route('incidents.show', $incident)->with('status', 'Incident updated.');
    }

    public function investigate(Request $r, Incident $incident)
    {
        $this->allow('update', 'incidents');
        $d = $r->validate([
            'status' => ['required', Rule::in(array_keys(config('ehs.incident_statuses')))], 'investigator_id' => 'nullable|integer|exists:users,id', 'investigation_due' => 'nullable|date',
            'root_cause_category' => ['nullable', Rule::in(config('ehs.root_causes'))], 'whys' => 'nullable|array|max:5', 'whys.*' => 'nullable|string|max:500',
            'root_cause' => 'nullable|string|max:3000', 'contributing_factors' => 'nullable|string|max:3000',
        ]);
        $d['whys'] = array_values(array_filter(array_map('trim', $d['whys'] ?? [])));
        if ($d['status'] === 'closed') {
            if (empty($d['root_cause']) && $incident->type !== 'near_miss') {
                return back()->withInput()->withErrors(['root_cause' => 'A root cause is required before closing a non-near-miss incident.']);
            }
            if ($incident->capas()->where('status', '!=', 'closed')->exists()) {
                return back()->withInput()->withErrors(['status' => 'Close or verify all linked CAPA actions before closing the incident.']);
            }
        }
        $wasAssigned = $incident->investigator_id;
        $incident->update($d + ['closed_at' => $d['status'] === 'closed' ? ($incident->closed_at ?? now()) : null]);
        if ($incident->investigator_id && $incident->investigator_id !== $wasAssigned) {
            Notifier::send(User::find($incident->investigator_id), "Investigation assigned: {$incident->reference}", $incident->title, route('incidents.show', $incident, false));
        }

        return back()->with('status', 'Investigation saved.');
    }

    public function capa(Request $r, Incident $incident)
    {
        $this->allow('create', 'capas');
        $d = $r->validate(['title' => 'required|string|max:200', 'severity' => 'required|in:low,medium,high,critical', 'assigned_to' => 'nullable|integer|exists:users,id', 'due_date' => 'required|date|after_or_equal:today', 'actions' => 'nullable|string|max:3000']);
        $capa = $this->makeCapa($incident, $d + ['actions' => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($d['actions'] ?? '')))))], $r->user());

        return back()->with('status', $capa->reference.' created.');
    }

    private function makeCapa(Incident $inc, array $d, User $by): Capa
    {
        $capa = Capa::create([
            'reference' => Ref::next('CAPA', 'capas', false), 'title' => $d['title'], 'description' => $inc->description, 'category' => 'Other', 'severity' => $d['severity'],
            'zone_id' => $inc->zone_id, 'assigned_to' => $d['assigned_to'] ?? null, 'created_by' => $by->id, 'due_date' => $d['due_date'] ?? now()->addDays(14)->toDateString(),
            'actions' => $d['actions'] ?? [], 'source_type' => Incident::class, 'source_id' => $inc->id,
        ]);
        if ($capa->assigned_to) {
            Notifier::send(User::find($capa->assigned_to), "CAPA assigned: {$capa->reference}", $capa->title, route('capas.show', $capa, false));
        }

        return $capa;
    }

    public function destroy(Incident $incident)
    {
        $this->allow('delete', 'incidents');
        $incident->delete();

        return redirect()->route('incidents.index')->with('status', 'Incident deleted.');
    }
}
