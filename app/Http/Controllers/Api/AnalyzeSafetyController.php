<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Zone;
use App\Services\Ai\AiException;
use App\Services\SafetyVisionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AnalyzeSafetyController extends Controller
{
    public function __invoke(Request $r, SafetyVisionService $vision)
    {
        $this->allow('create', 'ai');

        $d = $r->validate([
            'photo' => 'nullable', // file (multipart) or base64 string (json)
            'photo_base64' => 'nullable|string',
            'image_base64' => 'nullable|string',
            'zone_id' => 'nullable|integer|exists:zones,id',
            'zone' => 'nullable|string|max:120',
            'inspection_type' => 'required|string|max:80',
            'demo' => 'nullable|boolean',
            'persist' => 'nullable|boolean',
        ]);

        $zoneName = $d['zone'] ?? ($d['zone_id'] ?? null ? (Zone::find($d['zone_id'])?->name ?? 'General area') : 'General area');
        $inspectionType = $d['inspection_type'];

        $bytes = null;
        if ($r->hasFile('photo')) {
            $r->validate(['photo' => 'image|max:12288|mimes:jpg,jpeg,png,webp']);
            $bytes = $this->resize($r->file('photo')->getRealPath());
        } else {
            $raw = $d['photo_base64'] ?? $d['image_base64'] ?? (is_string($r->input('photo')) ? $r->input('photo') : null);
            if (is_string($raw) && $raw !== '') {
                $bytes = $this->decodeBase64Image($raw);
            }
        }

        abort_unless($bytes, 422, 'Provide a photo file (multipart) or photo_base64/image_base64 (JSON).');

        try {
            $result = $vision->analyze($bytes, $zoneName, $inspectionType, (bool) $r->boolean('demo'));
        } catch (AiException $e) {
            return response()->json(['error' => $e->getMessage()], $e->status >= 400 && $e->status < 600 ? $e->status : 502);
        }

        // Optionally persist when requested (useful for API clients that want a stored report)
        if ($r->boolean('persist')) {
            $path = 'ai/'.Str::uuid().'.jpg';
            Storage::disk('local')->put($path, $bytes);
            $inspection = \App\Models\AiInspection::create([
                'zone_id' => $d['zone_id'] ?? null,
                'user_id' => $r->user()?->id,
                'inspection_type' => $inspectionType,
                'image_path' => $path,
                'overall_score' => $result['overallScore'],
                'risk_level' => $result['riskLevel'],
                'summary' => $result['summary'],
                'hazards' => array_map(fn ($h) => [
                    'title' => $h['title'], 'category' => $h['category'], 'severity' => $h['severity'],
                    'description' => $h['visualDescription'], 'standard' => $h['standard'],
                    'actions' => $h['immediateFix'], 'ppe' => $h['missingPpe'],
                ], $result['hazards']),
                'positives' => $result['positiveObservations'],
                'capa_map' => [],
                'source' => $result['source'] === 'demo' ? 'demo' : 'ai',
                'model' => $result['model'],
            ]);
            $result['inspectionId'] = $inspection->id;
            $result['reportUrl'] = route('ai.photo.show', $inspection, false);
        }

        return response()->json($result);
    }

    private function decodeBase64Image(string $raw): string
    {
        if (preg_match('/^data:.*?;base64,(.*)$/', $raw, $m)) {
            $raw = $m[1];
        }
        $raw = str_replace(["\n", "\r", ' '], '', $raw);
        $bin = base64_decode($raw, true);
        abort_unless(is_string($bin) && $bin !== '', 422, 'Invalid base64 image payload.');
        // Normalize/resize for consistency
        $tmp = tempnam(sys_get_temp_dir(), 'ehsimg');
        file_put_contents($tmp, $bin);
        try {
            return $this->resize($tmp);
        } finally {
            @unlink($tmp);
        }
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
}
