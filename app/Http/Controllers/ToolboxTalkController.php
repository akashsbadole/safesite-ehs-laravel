<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\ToolboxTalk;
use App\Models\User;
use App\Models\Zone;
use App\Services\Ai\AiException;
use App\Services\Ai\AiTasks;
use App\Services\Ai\Fallbacks;
use Illuminate\Http\Request;

class ToolboxTalkController extends Controller
{
    public function index()
    {
        $this->allow('view', 'training');

        return view('training.talks', ['items' => ToolboxTalk::withCount('attendees')->with('conductor', 'zone')->latest('held_at')->paginate(15)]);
    }

    public function create()
    {
        $this->allow('create', 'talks');

        return view('training.talk-form', ['item' => null, 'zones' => Zone::orderBy('name')->pluck('name', 'id'), 'users' => User::where('is_active', true)->orderBy('name')->pluck('name', 'id')]);
    }

    private function lines(?string $s): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $s))));
    }

    private function data(Request $r): array
    {
        $d = $r->validate(['topic' => 'required|string|max:200', 'held_at' => 'required|date', 'zone_id' => 'nullable|integer|exists:zones,id', 'conducted_by' => 'nullable|integer|exists:users,id', 'duration_min' => 'required|integer|min:1|max:240',
            'key_points' => 'nullable|string|max:4000', 'discussion' => 'nullable|string|max:3000', 'notes' => 'nullable|string|max:3000', 'attendees' => 'nullable|array', 'attendees.*' => 'integer|exists:users,id']);

        return $d;
    }

    public function store(Request $r)
    {
        $this->allow('create', 'talks');
        $d = $this->data($r);
        $t = ToolboxTalk::create(['topic' => $d['topic'], 'held_at' => $d['held_at'], 'zone_id' => $d['zone_id'] ?? null, 'conducted_by' => $d['conducted_by'] ?? $r->user()->id, 'duration_min' => $d['duration_min'],
            'key_points' => $this->lines($d['key_points'] ?? ''), 'discussion' => $this->lines($d['discussion'] ?? ''), 'notes' => $d['notes'] ?? null, 'quiz' => [], 'source' => 'manual']);
        $t->attendees()->sync($d['attendees'] ?? []);

        return redirect()->route('talks.show', $t)->with('status', 'Toolbox talk recorded.');
    }

    public function show(ToolboxTalk $talk)
    {
        $this->allow('view', 'training');

        return view('training.talk-show', ['t' => $talk->load('attendees', 'conductor', 'zone')]);
    }

    public function edit(ToolboxTalk $talk)
    {
        $this->allow('update', 'talks');

        return view('training.talk-form', ['item' => $talk->load('attendees'), 'zones' => Zone::orderBy('name')->pluck('name', 'id'), 'users' => User::where('is_active', true)->orderBy('name')->pluck('name', 'id')]);
    }

    public function update(Request $r, ToolboxTalk $talk)
    {
        $this->allow('update', 'talks');
        $d = $this->data($r);
        $talk->update(['topic' => $d['topic'], 'held_at' => $d['held_at'], 'zone_id' => $d['zone_id'] ?? null, 'conducted_by' => $d['conducted_by'] ?? $talk->conducted_by, 'duration_min' => $d['duration_min'],
            'key_points' => $this->lines($d['key_points'] ?? ''), 'discussion' => $this->lines($d['discussion'] ?? ''), 'notes' => $d['notes'] ?? null]);
        $talk->attendees()->sync($d['attendees'] ?? []);

        return redirect()->route('talks.show', $talk)->with('status', 'Talk updated.');
    }

    public function generate(Request $r)
    {
        $this->allow('ai', 'ai');
        $this->allow('create', 'talks');
        $d = $r->validate(['topic' => 'required|string|min:3|max:200']);
        $context = Incident::latest('occurred_at')->limit(6)->get()->map(fn ($i) => "{$i->type}: {$i->title}")->implode('; ');
        try {
            [$t, $offline] = AiTasks::run('toolbox', ['topic' => $d['topic'], 'context' => $context], null, fn () => Fallbacks::toolbox($d['topic']));
        } catch (AiException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        $talk = ToolboxTalk::create(['topic' => $t['title'], 'held_at' => now(), 'conducted_by' => $r->user()->id, 'duration_min' => $t['duration_min'], 'key_points' => $t['key_points'], 'discussion' => $t['discussion'], 'quiz' => $t['quiz'], 'source' => $offline ? 'demo' : 'ai']);

        return redirect()->route('talks.edit', $talk)->with('status', ($offline ? 'Offline template' : 'AI talk').' created — add attendees and save.');
    }

    public function destroy(ToolboxTalk $talk)
    {
        $this->allow('delete', 'talks');
        $talk->attendees()->detach();
        $talk->delete();

        return redirect()->route('talks.index')->with('status', 'Talk deleted.');
    }
}
