<?php

namespace App\Http\Controllers;

use App\Http\Requests\InspectionSaveRequest;
use App\Models\Capa;
use App\Models\ChecklistTemplate;
use App\Models\Inspection;
use App\Models\InspectionResponse;
use App\Models\InspectionSchedule;
use App\Models\Zone;
use App\Services\Notifier;
use App\Support\Ref;
use Illuminate\Http\Request;

class InspectionController extends Controller
{
    public function index(Request $r)
    {
        $this->allow('view', 'inspections');
        $q = Inspection::with('template', 'zone', 'inspector')->latest('started_at');
        if ($r->filled('template_id')) {
            $q->where('template_id', $r->query('template_id'));
        }
        if ($r->filled('status')) {
            $q->where('status', $r->query('status'));
        }

        return view('inspections.index', ['items' => $q->paginate(20)->withQueryString(), 'templates' => ChecklistTemplate::where('is_active', true)->orderBy('name')->pluck('name', 'id'), 'zones' => Zone::orderBy('name')->pluck('name', 'id')]);
    }

    public function start(Request $r)
    {
        $this->allow('create', 'inspections');
        $d = $r->validate(['template_id' => 'required|integer|exists:checklist_templates,id', 'zone_id' => 'nullable|integer|exists:zones,id', 'schedule_id' => 'nullable|integer|exists:inspection_schedules,id']);
        $t = ChecklistTemplate::with('items')->findOrFail($d['template_id']);
        abort_if($t->items->isEmpty(), 422, 'This template has no items.');
        $insp = Inspection::create(['template_id' => $t->id, 'zone_id' => $d['zone_id'] ?? null, 'schedule_id' => $d['schedule_id'] ?? null, 'performed_by' => $r->user()->id, 'status' => 'in_progress', 'started_at' => now()]);
        foreach ($t->items as $it) {
            InspectionResponse::create(['inspection_id' => $insp->id, 'item_id' => $it->id]);
        }

        return redirect()->route('inspections.show', $insp);
    }

    public function show(Inspection $inspection)
    {
        $this->allow('view', 'inspections');
        $inspection->load('template', 'zone', 'inspector', 'responses.item', 'responses.attachments');

        return view('inspections.show', ['i' => $inspection, 'sections' => $inspection->responses->groupBy(fn ($x) => $x->item->section ?: 'General')]);
    }

    /** Save answers; with complete=1 validate, score, and raise CAPA for every failed item. */
    public function save(InspectionSaveRequest $r, Inspection $inspection)
    {
        $this->allow('create', 'inspections');
        abort_if($inspection->status === 'completed', 403, 'This inspection is already completed.');
        abort_unless($inspection->performed_by === $r->user()->id || $r->user()->allows('update', 'inspections'), 403);
        $inspection->load('responses.item');
        $res = (array) $r->input('r', []);
        $complete = $r->boolean('complete');
        $errors = [];
        foreach ($inspection->responses as $resp) {
            $row = $res[$resp->id] ?? [];
            $result = in_array($row['result'] ?? null, ['pass', 'fail', 'na'], true) ? $row['result'] : null;
            $note = trim((string) ($row['note'] ?? ''));
            if ($complete) {
                if (! $result) {
                    $errors["r.{$resp->id}.result"] = 'Answer every item: '.$resp->item->text;
                } elseif ($result === 'fail' && $note === '') {
                    $errors["r.{$resp->id}.note"] = 'A note is required for the failed item: '.$resp->item->text;
                }
            }
            $resp->fill(['result' => $result, 'note' => $note ?: null])->save();
            $uploadedEvidence = false;
            if ($r->hasFile("evidence.{$resp->id}")) {
                $f = $r->file("evidence.{$resp->id}");
                if ($f->isValid() && in_array(strtolower($f->getClientOriginalExtension()), ['jpg', 'jpeg', 'png', 'webp'], true) && $f->getSize() < 10 * 1024 * 1024) {
                    $resp->attachments()->create(['user_id' => $r->user()->id, 'path' => $f->store('attachments', 'local'), 'original_name' => $f->getClientOriginalName(), 'mime' => $f->getClientMimeType(), 'size' => $f->getSize(), 'caption' => 'Evidence']);
                    $uploadedEvidence = true;
                }
            }
            if ($complete && $result === 'fail' && $note !== '' && ! $uploadedEvidence && ! $resp->attachments()->exists()) {
                $errors["r.{$resp->id}.evidence"] = 'Photo evidence is required for the failed item: '.$resp->item->text;
            }
        }
        $inspection->update(['notes' => $r->input('notes')]);
        if ($complete && $errors) {
            return back()->withErrors($errors)->withInput();
        }
        if (! $complete) {
            return back()->with('status', 'Progress saved.');
        }
        $this->finish($inspection->fresh('responses.item', 'zone', 'template'), $r);

        return redirect()->route('inspections.show', $inspection)->with('status', 'Inspection completed.');
    }

    private function finish(Inspection $i, Request $r): void
    {
        $pass = 0;
        $total = 0;
        $criticalFail = false;
        foreach ($i->responses as $resp) {
            if ($resp->result === 'na') {
                continue;
            }
            $w = $resp->item->critical ? 3 : 1;
            $total += $w;
            if ($resp->result === 'pass') {
                $pass += $w;
            } else {
                $criticalFail = $criticalFail || $resp->item->critical;
                if (! $resp->capa_id) {
                    $capa = Capa::create([
                        'reference' => Ref::next('CAPA', 'capas', false), 'title' => $i->template->name.': '.$resp->item->text, 'description' => $resp->note, 'category' => 'Other',
                        'severity' => $resp->item->critical ? 'high' : 'medium', 'zone_id' => $i->zone_id, 'created_by' => $r->user()->id, 'due_date' => now()->addDays($resp->item->critical ? 3 : 10)->toDateString(),
                        'source_type' => Inspection::class, 'source_id' => $i->id,
                    ]);
                    $resp->update(['capa_id' => $capa->id]);
                }
            }
        }
        $i->update(['status' => 'completed', 'completed_at' => now(), 'score' => $total ? (int) round($pass / $total * 100) : 100]);
        if ($i->schedule_id && ($s = InspectionSchedule::find($i->schedule_id))) {
            $s->advance();
        }
        if ($criticalFail) {
            Notifier::send(Notifier::managers(), "Critical item failed: {$i->template->name}", ($i->zone?->name ?? 'Site').' — see inspection #'.$i->id, route('inspections.show', $i, false));
        }
    }

    public function destroy(Inspection $inspection)
    {
        $this->allow('delete', 'inspections');
        $inspection->responses()->delete();
        $inspection->delete();

        return redirect()->route('inspections.index')->with('status', 'Inspection deleted.');
    }
}
