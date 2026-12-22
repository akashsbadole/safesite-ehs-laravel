<?php

namespace App\Http\Controllers;

use App\Models\RiskAssessment;
use App\Models\RiskStep;
use App\Models\Zone;
use App\Services\Ai\AiException;
use App\Services\Ai\AiTasks;
use App\Services\Ai\Fallbacks;
use App\Support\Ref;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RiskAssessmentController extends Controller
{
    public function index(Request $r)
    {
        $this->allow('view', 'risk');
        $items = RiskAssessment::with('zone', 'steps')->latest()->get();
        // 5x5 heat-map of all steps' residual ratings across the register
        $grid = [];
        foreach ($items as $ra) {
            foreach ($ra->steps as $s) {
                $grid[$s->residual_likelihood][$s->residual_severity] = ($grid[$s->residual_likelihood][$s->residual_severity] ?? 0) + 1;
            }
        }

        return view('risk.index', ['items' => $items, 'grid' => $grid]);
    }

    public function create()
    {
        $this->allow('create', 'risk');

        return view('risk.form', ['item' => null, 'zones' => Zone::orderBy('name')->pluck('name', 'id'), 'steps' => [$this->blank()]]);
    }

    private function blank(): array
    {
        return ['step' => '', 'hazard' => '', 'consequence' => '', 'likelihood' => 3, 'severity' => 3, 'controls' => '', 'residual_likelihood' => 2, 'residual_severity' => 2];
    }

    public function edit(RiskAssessment $risk)
    {
        $this->allow('update', 'risk');
        $steps = $risk->steps->map(fn ($s) => ['step' => $s->step, 'hazard' => $s->hazard, 'consequence' => $s->consequence, 'likelihood' => $s->likelihood, 'severity' => $s->severity,
            'controls' => collect($s->controls)->map(fn ($c) => $c['level'].': '.$c['text'])->implode(PHP_EOL), 'residual_likelihood' => $s->residual_likelihood, 'residual_severity' => $s->residual_severity])->all();

        return view('risk.form', ['item' => $risk, 'zones' => Zone::orderBy('name')->pluck('name', 'id'), 'steps' => $steps ?: [$this->blank()]]);
    }

    private function parseControls(?string $text): array
    {
        $out = [];
        foreach (preg_split('/\R/', (string) $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            [$lvl, $txt] = array_pad(explode(':', $line, 2), 2, null);
            $match = collect(config('ehs.control_levels'))->first(fn ($l) => strcasecmp($l, trim((string) $lvl)) === 0);
            $out[] = $match && $txt !== null ? ['level' => $match, 'text' => trim($txt)] : ['level' => 'Administrative', 'text' => $line];
        }

        return $out;
    }

    private function persist(Request $r, ?RiskAssessment $ra): RiskAssessment
    {
        $d = $r->validate([
            'title' => 'required|string|max:200', 'task_description' => 'nullable|string|max:3000', 'zone_id' => 'nullable|integer|exists:zones,id', 'review_date' => 'required|date', 'emergency_notes' => 'nullable|string|max:2000',
            'ppe' => 'nullable|array', 'permits_required' => 'nullable|string|max:500',
            'steps' => 'required|array|min:1|max:25', 'steps.*.step' => 'required|string|max:200', 'steps.*.hazard' => 'required|string|max:800', 'steps.*.consequence' => 'nullable|string|max:500',
            'steps.*.likelihood' => 'required|integer|between:1,5', 'steps.*.severity' => 'required|integer|between:1,5', 'steps.*.controls' => 'nullable|string|max:2000',
            'steps.*.residual_likelihood' => 'required|integer|between:1,5', 'steps.*.residual_severity' => 'required|integer|between:1,5',
        ]);

        return DB::transaction(function () use ($d, $ra, $r) {
            $fields = ['title' => $d['title'], 'task_description' => $d['task_description'] ?? null, 'zone_id' => $d['zone_id'] ?? null, 'review_date' => $d['review_date'], 'emergency_notes' => $d['emergency_notes'] ?? null,
                'ppe' => array_values($d['ppe'] ?? []), 'permits_required' => array_values(array_filter(array_map('trim', explode(',', (string) ($d['permits_required'] ?? '')))))];
            if ($ra) {
                $ra->update($fields + ['status' => 'draft', 'approved_by' => null]);
                $ra->steps()->delete();
            } else {
                $ra = RiskAssessment::create($fields + ['reference' => Ref::next('RA', 'risk_assessments', false), 'assessed_by' => $r->user()->id, 'status' => 'draft', 'source' => 'manual']);
            }
            foreach (array_values($d['steps']) as $n => $s) {
                RiskStep::create(['risk_assessment_id' => $ra->id, 'sort' => $n, 'step' => $s['step'], 'hazard' => $s['hazard'], 'consequence' => $s['consequence'] ?? null,
                    'likelihood' => $s['likelihood'], 'severity' => $s['severity'], 'controls' => $this->parseControls($s['controls'] ?? ''),
                    'residual_likelihood' => min($s['residual_likelihood'], $s['likelihood']), 'residual_severity' => min($s['residual_severity'], $s['severity'])]);
            }

            return $ra;
        });
    }

    public function store(Request $r)
    {
        $this->allow('create', 'risk');
        $ra = $this->persist($r, null);

        return redirect()->route('risk.show', $ra)->with('status', $ra->reference.' saved as draft.');
    }

    public function update(Request $r, RiskAssessment $risk)
    {
        $this->allow('update', 'risk');
        $this->persist($r, $risk);

        return redirect()->route('risk.show', $risk)->with('status', 'Risk assessment updated — it needs re-approval.');
    }

    public function show(RiskAssessment $risk)
    {
        $this->allow('view', 'risk');

        return view('risk.show', ['ra' => $risk->load('zone', 'assessor', 'steps')]);
    }

    public function approve(Request $r, RiskAssessment $risk)
    {
        $this->allow('approve', 'risk');
        if ($risk->assessed_by === $r->user()->id && ! $r->user()->isAdmin()) {
            return back()->with('error', 'Segregation of duties: another person must approve your assessment.');
        }
        $risk->update(['status' => 'approved', 'approved_by' => $r->user()->id]);

        return back()->with('status', 'Risk assessment approved.');
    }

    /** AI (or offline) JSA generator → saves an editable draft. */
    public function generate(Request $r)
    {
        $this->allow('ai', 'ai');
        $this->allow('create', 'risk');
        $d = $r->validate(['task' => 'required|string|min:8|max:800', 'zone_id' => 'nullable|integer|exists:zones,id']);
        $zone = $d['zone_id'] ? Zone::find($d['zone_id']) : null;
        try {
            [$j, $offline] = AiTasks::run('jsa', ['task' => $d['task'], 'zone' => $zone?->name], null, fn () => Fallbacks::jsa($d['task']));
        } catch (AiException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        if (empty($j['steps'])) {
            return back()->withInput()->with('error', 'The model returned no steps. Please rephrase the task and try again.');
        }
        $ra = DB::transaction(function () use ($j, $d, $zone, $r, $offline) {
            $ra = RiskAssessment::create(['reference' => Ref::next('RA', 'risk_assessments', false), 'title' => $j['title'], 'task_description' => $d['task'], 'zone_id' => $zone?->id, 'assessed_by' => $r->user()->id,
                'status' => 'draft', 'review_date' => now()->addYear()->toDateString(), 'ppe' => $j['ppe'], 'permits_required' => $j['permits_required'], 'emergency_notes' => $j['emergency_notes'], 'source' => $offline ? 'demo' : 'ai']);
            foreach ($j['steps'] as $n => $s) {
                RiskStep::create(['risk_assessment_id' => $ra->id, 'sort' => $n] + collect($s)->only(['step', 'hazard', 'consequence', 'likelihood', 'severity', 'controls', 'residual_likelihood', 'residual_severity'])->all());
            }

            return $ra;
        });

        return redirect()->route('risk.edit', $ra)->with('status', ($offline ? 'Offline template' : 'AI draft').' created — review every step before approving.');
    }

    public function destroy(RiskAssessment $risk)
    {
        $this->allow('delete', 'risk');
        $risk->steps()->delete();
        $risk->delete();

        return redirect()->route('risk.index')->with('status', 'Risk assessment deleted.');
    }
}
