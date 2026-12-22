<?php

namespace App\Http\Controllers;

use App\Models\Capa;
use App\Models\User;
use App\Models\Zone;
use App\Services\Notifier;
use App\Support\Ref;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CapaController extends Controller
{
    public function index(Request $r)
    {
        $this->allow('view', 'capas');
        $q = Capa::with('zone', 'assignee')->orderByRaw("case severity when 'critical' then 1 when 'high' then 2 when 'medium' then 3 else 4 end")->orderBy('due_date');
        foreach (['status', 'severity', 'zone_id', 'assigned_to'] as $f) {
            if ($r->filled($f)) {
                $q->where($f, $r->query($f));
            }
        }
        if ($r->boolean('mine')) {
            $q->where('assigned_to', $r->user()->id);
        }
        if ($r->boolean('overdue')) {
            $q->where('status', '!=', 'closed')->whereDate('due_date', '<', now()->toDateString());
        }
        if ($s = trim((string) $r->query('q'))) {
            $q->where(fn ($w) => $w->where('title', 'like', "%$s%")->orWhere('reference', 'like', "%$s%"));
        }
        if ($r->query('export') === 'csv') {
            $this->allow('export', 'capas');

            return response()->streamDownload(function () use ($q) {
                $h = fopen('php://output', 'w');
                fputcsv($h, ['Reference', 'Title', 'Severity', 'Status', 'Zone', 'Assignee', 'Due', 'Completed']);
                foreach ($q->get() as $c) {
                    fputcsv($h, [$c->reference, $c->title, $c->severity, $c->status, $c->zone?->name, $c->assignee?->name, $c->due_date->format('Y-m-d'), $c->completed_at?->format('Y-m-d')]);
                }
                fclose($h);
            }, 'capa-'.date('Ymd').'.csv', ['Content-Type' => 'text/csv']);
        }
        $board = $r->query('view') === 'board';
        $items = $board ? $q->get() : $q->paginate(25)->withQueryString();

        return view('capas.index', ['items' => $items, 'board' => $board, 'zones' => Zone::orderBy('name')->pluck('name', 'id'), 'users' => User::where('is_active', true)->orderBy('name')->pluck('name', 'id')]);
    }

    public function create()
    {
        $this->allow('create', 'capas');

        return view('capas.form', ['item' => null, 'zones' => Zone::orderBy('name')->pluck('name', 'id'), 'users' => User::where('is_active', true)->orderBy('name')->pluck('name', 'id')]);
    }

    private function rules(): array
    {
        return [
            'title' => 'required|string|max:200', 'description' => 'nullable|string|max:4000', 'category' => ['nullable', Rule::in(config('ehs.hazard_categories'))],
            'severity' => ['required', Rule::in(array_keys(config('ehs.severities')))], 'zone_id' => 'nullable|integer|exists:zones,id', 'assigned_to' => 'nullable|integer|exists:users,id',
            'due_date' => 'required|date', 'actions' => 'nullable|string|max:4000',
        ];
    }

    private function lines(?string $s): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $s))));
    }

    public function store(Request $r)
    {
        $this->allow('create', 'capas');
        $d = $r->validate($this->rules());
        $capa = Capa::create(array_merge($d, ['actions' => $this->lines($d['actions'] ?? ''), 'reference' => Ref::next('CAPA', 'capas', false), 'created_by' => $r->user()->id]));
        $this->notifyAssignee($capa);

        return redirect()->route('capas.show', $capa)->with('status', $capa->reference.' created.');
    }

    private function notifyAssignee(Capa $c): void
    {
        if ($c->assigned_to) {
            Notifier::send(User::find($c->assigned_to), "CAPA assigned: {$c->reference}", $c->title, route('capas.show', $c, false));
        }
    }

    public function show(Capa $capa)
    {
        $this->allow('view', 'capas');

        return view('capas.show', ['c' => $capa->load('zone', 'assignee', 'creator', 'verifier', 'source')]);
    }

    public function edit(Capa $capa)
    {
        $this->allow('update', 'capas');

        return view('capas.form', ['item' => $capa, 'zones' => Zone::orderBy('name')->pluck('name', 'id'), 'users' => User::where('is_active', true)->orderBy('name')->pluck('name', 'id')]);
    }

    public function update(Request $r, Capa $capa)
    {
        $this->allow('update', 'capas');
        $d = $r->validate($this->rules());
        $old = $capa->assigned_to;
        $capa->update(array_merge($d, ['actions' => $this->lines($d['actions'] ?? '')]));
        if ($capa->assigned_to && $capa->assigned_to !== $old) {
            $this->notifyAssignee($capa);
        }

        return redirect()->route('capas.show', $capa)->with('status', 'Action updated.');
    }

    /** Workflow: open → in_progress → pending_verification → closed (verifier ≠ assignee) → reopen. */
    public function transition(Request $r, Capa $capa, string $action)
    {
        $u = $r->user();
        $isOwner = $capa->assigned_to === $u->id;
        $canUpdate = $u->allows('update', 'capas');
        switch ($action) {
            case 'start':
                abort_unless(($isOwner || $canUpdate) && $capa->status === 'open', 403);
                $capa->update(['status' => 'in_progress']);
                $msg = 'Work started.';
                break;
            case 'submit':
                abort_unless(($isOwner || $canUpdate) && $capa->status === 'in_progress', 403);
                $d = $r->validate(['closure_notes' => 'required|string|min:5|max:3000']);
                if ($capa->attachments()->count() === 0) {
                    return back()->withErrors(['closure_notes' => 'Upload at least one proof / "after" photo or document before submitting for verification.'])->withInput();
                }
                $capa->update(['status' => 'pending_verification', 'completed_at' => now(), 'closure_notes' => $d['closure_notes']]);
                Notifier::send(Notifier::managers(), "CAPA ready to verify: {$capa->reference}", $capa->title, route('capas.show', $capa, false));
                $msg = 'Submitted for verification.';
                break;
            case 'close':
                $this->allow('approve', 'capas');
                abort_unless($capa->status === 'pending_verification', 403);
                if ($isOwner && ! $u->isAdmin()) {
                    return back()->with('error', 'Segregation of duties: the person who completed the action cannot verify it.');
                }
                $capa->update(['status' => 'closed', 'verified_by' => $u->id, 'verified_at' => now()]);
                $msg = 'Verified and closed.';
                break;
            case 'reject':
                $this->allow('approve', 'capas');
                abort_unless($capa->status === 'pending_verification', 403);
                $capa->update(['status' => 'in_progress', 'completed_at' => null]);
                Notifier::send($capa->assignee, "CAPA sent back: {$capa->reference}", 'Verification did not pass — please review.', route('capas.show', $capa, false));
                $msg = 'Sent back to the assignee.';
                break;
            case 'reopen':
                $this->allow('update', 'capas');
                abort_unless($capa->status === 'closed', 403);
                $capa->update(['status' => 'open', 'verified_by' => null, 'verified_at' => null, 'completed_at' => null]);
                $msg = 'Action reopened.';
                break;
            default:
                abort(404);
        }

        return back()->with('status', $msg);
    }

    public function destroy(Capa $capa)
    {
        $this->allow('delete', 'capas');
        $capa->delete();

        return redirect()->route('capas.index')->with('status', 'Action deleted.');
    }
}
