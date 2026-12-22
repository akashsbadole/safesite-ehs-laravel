<?php

namespace App\Http\Controllers;

use App\Models\AiInspection;
use App\Models\Capa;
use App\Models\Zone;
use App\Services\Ai\AiClient;
use App\Services\Ai\AiException;
use App\Services\Ai\AiTasks;
use App\Services\Ai\Copilot;
use App\Services\Ai\Fallbacks;
use App\Services\Ai\Insights;
use App\Services\Kpi;
use App\Support\Ref;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AiController extends Controller
{
    /* ---------- AI photo inspection ---------- */
    public function photoIndex()
    {
        $this->allow('view', 'ai');

        return view('ai.photo-index', ['items' => AiInspection::with('zone', 'user')->latest()->paginate(12), 'zones' => Zone::orderBy('name')->pluck('name', 'id'), 'aiOn' => AiClient::enabled()]);
    }

    public function photoStore(Request $r)
    {
        $this->allow('create', 'ai');
        $d = $r->validate(['photo' => 'required|image|max:12288|mimes:jpg,jpeg,png,webp', 'zone_id' => 'nullable|integer|exists:zones,id', 'inspection_type' => 'required|in:'.implode(',', config('ehs.inspection_types'))]);
        $zone = ! empty($d['zone_id'] ?? null) ? Zone::find($d['zone_id']) : null;
        $zoneName = $zone?->name ?? 'General area';
        $bytes = $this->resize($r->file('photo')->getRealPath());
        $path = 'ai/'.Str::uuid().'.jpg';
        Storage::disk('local')->put($path, $bytes);
        $demo = $r->boolean('demo');
        try {
            if ($demo) {
                $res = [Fallbacks::photo($zoneName, $d['inspection_type'], random_int(0, 2)), true, null];
            } else {
                $res = AiTasks::run('photo', ['zone' => $zoneName, 'type' => $d['inspection_type']], ['mime' => 'image/jpeg', 'base64' => base64_encode($bytes)], fn () => Fallbacks::photo($zoneName, $d['inspection_type'], random_int(0, 2)));
            }
        } catch (AiException $e) {
            Storage::disk('local')->delete($path);

            return back()->withInput()->with('error', $e->getMessage());
        }
        [$a, $offline, $model] = $res;
        $ai = AiInspection::create([
            'zone_id' => $zone?->id, 'user_id' => $r->user()->id, 'inspection_type' => $d['inspection_type'], 'image_path' => $path,
            'overall_score' => $a['overall_score'], 'risk_level' => $a['risk_level'], 'summary' => $a['summary'], 'hazards' => $a['hazards'],
            'positives' => $a['positives'], 'capa_map' => [], 'source' => $offline ? 'demo' : 'ai', 'model' => $model,
        ]);

        return redirect()->route('ai.photo.show', $ai)->with('status', $offline ? 'Demo sample analysis created (no AI key configured).' : 'AI analysis complete.');
    }

    private function resize(string $file): string
    {
        $img = @imagecreatefromstring((string) file_get_contents($file));
        abort_unless($img, 422, 'Could not read that image.');
        $w = imagesx($img);
        $h = imagesy($img);
        $scale = min(1, 1280 / max($w, $h));
        if ($scale < 1) {
            $img = imagescale($img, max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale)));
        }
        ob_start();
        imagejpeg($img, null, 82);
        $out = (string) ob_get_clean();
        imagedestroy($img);

        return $out;
    }

    public function photoShow(AiInspection $ai)
    {
        $this->allow('view', 'ai');

        return view('ai.photo-show', ['ai' => $ai->load('zone', 'user')]);
    }

    public function photoImage(AiInspection $ai)
    {
        $this->allow('view', 'ai');
        abort_unless(Storage::disk('local')->exists($ai->image_path), 404);

        return response()->file(Storage::disk('local')->path($ai->image_path), ['Content-Type' => 'image/jpeg']);
    }

    public function photoCapa(Request $r, AiInspection $ai)
    {
        $this->allow('create', 'capas');
        $idx = $r->input('all') ? array_keys($ai->hazards ?? []) : array_map('intval', (array) $r->input('index'));
        $map = $ai->capa_map ?? [];
        $n = 0;
        foreach ($idx as $i) {
            $h = ($ai->hazards ?? [])[$i] ?? null;
            if (! $h || isset($map[$i])) {
                continue;
            }
            $capa = Capa::create([
                'reference' => Ref::next('CAPA', 'capas', false), 'title' => $h['title'], 'description' => $h['description'], 'category' => $h['category'], 'severity' => $h['severity'],
                'zone_id' => $ai->zone_id, 'due_date' => now()->addDays(['critical' => 1, 'high' => 3, 'medium' => 7, 'low' => 14][$h['severity']] ?? 7)->toDateString(),
                'actions' => $h['actions'], 'created_by' => $r->user()->id, 'assigned_to' => null, 'source_type' => AiInspection::class, 'source_id' => $ai->id,
            ]);
            $map[$i] = ['id' => $capa->id, 'ref' => $capa->reference];
            $n++;
        }
        $ai->update(['capa_map' => $map]);

        return back()->with('status', $n ? "{$n} CAPA ticket(s) created." : 'Nothing new to create.');
    }

    /* ---------- Copilot ---------- */
    public function copilot(Request $r)
    {
        $this->allow('ai', 'copilot');

        return view('ai.copilot', ['messages' => $r->session()->get('copilot', []), 'aiOn' => AiClient::enabled()]);
    }

    public function copilotSend(Request $r)
    {
        $this->allow('ai', 'copilot');
        $d = $r->validate(['message' => 'required|string|max:1500']);
        $hist = $r->session()->get('copilot', []);
        $hist[] = ['role' => 'user', 'content' => $d['message']];
        try {
            [$answer, $offline] = Copilot::ask($hist);
        } catch (AiException $e) {
            return response()->json(['error' => $e->getMessage()], $e->status >= 400 && $e->status < 600 ? $e->status : 502);
        }
        $hist[] = ['role' => 'assistant', 'content' => $answer];
        $r->session()->put('copilot', array_slice($hist, -16));

        return response()->json(['answer' => $answer, 'offline' => $offline]);
    }

    public function copilotClear(Request $r)
    {
        $r->session()->forget('copilot');

        return back();
    }

    /* ---------- Tools ---------- */
    public function tools()
    {
        $this->allow('ai', 'ai');

        return view('ai.tools', ['aiOn' => AiClient::enabled(), 'zones' => Zone::orderBy('name')->pluck('name', 'id')]);
    }

    public function run(Request $r, string $task)
    {
        $this->allow('ai', 'ai');
        abort_unless(in_array($task, ['rca', 'chemical', 'insights'], true), 404);
        try {
            if ($task === 'insights') {
                $k = Kpi::snapshot();
                [$data, $offline, $model] = AiTasks::run('insights', ['facts' => Insights::facts($k)], null, fn () => ['headline' => 'Offline briefing based on current KPIs.', 'priorities' => collect(Insights::heuristic($k))->take(5)->pluck('action')->all(), 'insights' => collect(Insights::heuristic($k))->map(fn ($i) => ['title' => $i['title'], 'detail' => $i['detail'], 'tone' => $i['tone'], 'action' => $i['action']])->all()]);
            } elseif ($task === 'rca') {
                $d = $r->validate(['description' => 'required|string|min:10|max:3000', 'type' => 'nullable|string|max:40', 'zone' => 'nullable|string|max:80']);
                [$data, $offline, $model] = AiTasks::run('rca', $d, null, fn () => Fallbacks::rca($d['description']));
            } else {
                $d = $r->validate(['name' => 'required|string|max:150', 'cas' => 'nullable|string|max:40']);
                [$data, $offline, $model] = AiTasks::run('chemical', $d, null, fn () => Fallbacks::chemical($d['name']));
                if (! $data) {
                    return response()->json(['error' => 'Not in the offline library. Add an AI key in Settings to profile any chemical.'], 422);
                }
            }
        } catch (AiException $e) {
            return response()->json(['error' => $e->getMessage()], in_array($e->status, [401, 429, 501], true) ? $e->status : 502);
        }

        return response()->json(['data' => $data, 'offline' => $offline, 'model' => $model]);
    }
}
