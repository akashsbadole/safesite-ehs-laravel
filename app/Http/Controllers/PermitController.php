<?php

namespace App\Http\Controllers;

use App\Models\Permit;
use App\Models\Zone;
use App\Services\Notifier;
use App\Support\Ref;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PermitController extends Controller
{
    /** Confined-space atmosphere limits. @return string[] */
    public static function gasWarnings(?array $g): array
    {
        $w = [];
        $n = fn ($k) => isset($g[$k]) && $g[$k] !== '' ? (float) $g[$k] : null;
        if (($o2 = $n('o2')) !== null && ($o2 < 19.5 || $o2 > 23.5)) {
            $w[] = "Oxygen {$o2}% is outside the safe range (19.5–23.5%)";
        }
        if (($v = $n('lel')) !== null && $v >= 10) {
            $w[] = "LEL {$v}% is at or above 10% — flammable atmosphere";
        }
        if (($v = $n('h2s')) !== null && $v >= 10) {
            $w[] = "H₂S {$v} ppm is at or above 10 ppm";
        }
        if (($v = $n('co')) !== null && $v >= 35) {
            $w[] = "CO {$v} ppm is at or above 35 ppm";
        }

        return $w;
    }

    public function index(Request $r)
    {
        $this->allow('view', 'permits');
        $q = Permit::with('zone', 'requester')->latest('valid_from');
        foreach (['status', 'type', 'zone_id'] as $f) {
            if ($r->filled($f)) {
                $q->where($f, $r->query($f));
            }
        }

        return view('permits.index', ['items' => $q->paginate(20)->withQueryString(), 'zones' => Zone::orderBy('name')->pluck('name', 'id')]);
    }

    public function create()
    {
        $this->allow('create', 'permits');

        return view('permits.form', ['item' => null, 'zones' => Zone::orderBy('name')->pluck('name', 'id')]);
    }

    public function edit(Permit $permit)
    {
        $this->allow('create', 'permits');
        abort_unless(in_array($permit->status, ['draft', 'rejected'], true) && ($permit->requested_by === auth()->id() || auth()->user()->allows('update', 'permits')), 403);

        return view('permits.form', ['item' => $permit, 'zones' => Zone::orderBy('name')->pluck('name', 'id')]);
    }

    private function data(Request $r): array
    {
        $d = $r->validate([
            'type' => ['required', Rule::in(array_keys(config('ehs.permit_types')))], 'title' => 'required|string|max:200', 'description' => 'required|string|max:4000', 'hazards' => 'nullable|string|max:3000',
            'zone_id' => 'required|integer|exists:zones,id', 'valid_from' => 'required|date', 'valid_to' => 'required|date|after:valid_from', 'ppe' => 'nullable|array', 'ppe.*' => 'string|max:60',
            'gas' => 'nullable|array', 'gas.*' => 'nullable|numeric|min:0|max:100000', 'checks' => 'nullable|array',
        ]);
        $items = config('ehs.permit_checklists.'.$d['type'], []);
        $checks = (array) ($d['checks'] ?? []);
        $d['checklist'] = array_map(fn ($t, $i) => ['text' => $t, 'checked' => isset($checks[$i])], $items, array_keys($items));
        $d['gas_readings'] = $d['type'] === 'confined_space' ? array_filter((array) ($d['gas'] ?? []), fn ($v) => $v !== null && $v !== '') : null;
        $d['ppe'] = array_values($d['ppe'] ?? []);
        unset($d['gas'], $d['checks']);

        return $d;
    }

    public function store(Request $r)
    {
        $this->allow('create', 'permits');
        $d = $this->data($r);
        $p = Permit::create($d + ['reference' => Ref::next('PTW', 'permits'), 'requested_by' => $r->user()->id, 'status' => 'draft']);
        $this->logGas($p, $r->user()->id, 'draft');

        return redirect()->route('permits.show', $p)->with('status', $p->reference.' saved as draft. Submit it for approval when ready.');
    }

    public function update(Request $r, Permit $permit)
    {
        abort_unless(in_array($permit->status, ['draft', 'rejected'], true), 403);
        $this->allow('create', 'permits');
        $permit->update($this->data($r) + ['status' => 'draft']);
        $permit->refresh();
        $this->logGas($permit, $r->user()->id, 'updated');

        return redirect()->route('permits.show', $permit)->with('status', 'Permit updated.');
    }

    public function show(Permit $permit)
    {
        $this->allow('view', 'permits');

        return view('permits.show', ['p' => $permit->load('zone', 'requester', 'approver'), 'conflicts' => in_array($permit->status, ['pending', 'draft'], true) ? $permit->conflicts() : collect(), 'gasWarnings' => self::gasWarnings($permit->gas_readings)]);
    }

    public function transition(Request $r, Permit $permit, string $action)
    {
        $u = $r->user();
        switch ($action) {
            case 'submit':
                abort_unless($permit->status === 'draft' && ($permit->requested_by === $u->id || $u->allows('update', 'permits')), 403);
                if ($permit->type === 'confined_space' && ! $permit->gas_readings) {
                    return back()->with('error', 'Record atmospheric gas readings before submitting a confined-space permit.');
                }
                if (collect($permit->checklist)->contains(fn ($c) => ! $c['checked'])) {
                    return back()->with('error', 'Complete every safety precaution on the checklist before submitting.');
                }
                $permit->update(['status' => 'pending']);
                Notifier::send(\App\Models\User::withoutGlobalScopes()->where('is_active', true)->whereIn('role', ['admin', 'manager', 'supervisor'])->where('id', '!=', $u->id)->get(), "Permit awaiting approval: {$permit->reference}", $permit->title, route('permits.show', $permit, false));
                $msg = 'Submitted for approval.';
                break;
            case 'approve':
                $this->allow('approve', 'permits');
                abort_unless($permit->status === 'pending', 403);
                if ($permit->requested_by === $u->id && ! $u->isAdmin()) {
                    return back()->with('error', 'Segregation of duties: you cannot approve your own permit.');
                }
                if (self::gasWarnings($permit->gas_readings)) {
                    return back()->with('error', 'Gas readings are outside safe limits — the permit cannot be approved. Re-test and edit the permit.');
                }
                if ($permit->conflicts()->isNotEmpty() && ! $r->boolean('ack_conflict')) {
                    return back()->with('error', 'Another permit overlaps in this zone. Tick “I have reviewed the simultaneous-operations conflict” to approve.');
                }
                $permit->update(['status' => 'approved', 'approved_by' => $u->id]);
                Notifier::send(\App\Models\User::find($permit->requested_by), "Permit approved: {$permit->reference}", $permit->title, route('permits.show', $permit, false));
                $this->logGas($permit, $u->id, 'approved');
                $msg = 'Permit approved.';
                break;
            case 'reject':
                $this->allow('approve', 'permits');
                abort_unless($permit->status === 'pending', 403);
                $d = $r->validate(['rejection_reason' => 'required|string|max:1000']);
                $permit->update(['status' => 'rejected', 'rejection_reason' => $d['rejection_reason']]);
                Notifier::send(\App\Models\User::find($permit->requested_by), "Permit rejected: {$permit->reference}", $d['rejection_reason'], route('permits.show', $permit, false));
                $msg = 'Permit rejected.';
                break;
            case 'activate':
                abort_unless($permit->status === 'approved' && ($permit->requested_by === $u->id || $u->allows('update', 'permits')), 403);
                if ($permit->valid_to->isPast()) {
                    return back()->with('error', 'This permit has expired; create a new one.');
                }
                $permit->update(['status' => 'active']);
                $this->logGas($permit, $u->id, 'active');
                $msg = 'Work started — permit is active.';
                break;
            case 'close':
                abort_unless(in_array($permit->status, ['active', 'approved'], true) && ($permit->requested_by === $u->id || $u->allows('update', 'permits')), 403);
                $d = $r->validate([
                    'closeout_notes' => 'required|string|max:2000',
                    'closeout_checklist' => 'nullable|array',
                    'closeout_checklist.*' => 'nullable|string|max:200',
                    'gas' => 'nullable|array',
                    'gas.*' => 'nullable|numeric|min:0|max:100000',
                ]);
                $gas = array_filter((array) ($d['gas'] ?? []), fn ($v) => $v !== null && $v !== '');
                $updates = ['status' => 'closed', 'closed_at' => now(), 'closeout_notes' => $d['closeout_notes'], 'closeout_checklist' => array_values(array_filter($d['closeout_checklist'] ?? []))];
                if ($gas) {
                    $updates['gas_readings'] = $gas;
                    $this->logGas($permit, $u->id, 'closeout', $gas);
                }
                $permit->update($updates);
                $msg = 'Permit closed out.';
                break;
            default:
                abort(404);
        }

        return back()->with('status', $msg);
    }

    private function logGas(Permit $permit, ?int $userId, string $stage, ?array $readings = null): void
    {
        $readings = $readings ?? $permit->gas_readings;
        if (! $readings) {
            return;
        }
        $log = $permit->gas_readings_log ?? [];
        $log[] = [
            'at' => now()->toDateTimeString(),
            'by' => $userId,
            'stage' => $stage,
            'readings' => $readings,
        ];
        $permit->forceFill(['gas_readings_log' => array_slice($log, -50)])->saveQuietly();
    }

    public function destroy(Permit $permit)
    {
        $this->allow('delete', 'permits');
        $permit->delete();

        return redirect()->route('permits.index')->with('status', 'Permit deleted.');
    }
}
