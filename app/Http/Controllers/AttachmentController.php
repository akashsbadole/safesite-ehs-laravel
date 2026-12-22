<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Capa;
use App\Models\Chemical;
use App\Models\Comment;
use App\Models\ComplianceItem;
use App\Models\Contractor;
use App\Models\Drill;
use App\Models\Equipment;
use App\Models\Incident;
use App\Models\Inspection;
use App\Models\InspectionResponse;
use App\Models\Observation;
use App\Models\Permit;
use App\Models\RiskAssessment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AttachmentController extends Controller
{
    public const MAP = [
        'incident' => [Incident::class, 'incidents'], 'capa' => [Capa::class, 'capas'], 'observation' => [Observation::class, 'observations'],
        'inspection' => [Inspection::class, 'inspections'], 'response' => [InspectionResponse::class, 'inspections'], 'permit' => [Permit::class, 'permits'],
        'risk' => [RiskAssessment::class, 'risk'], 'chemical' => [Chemical::class, 'chemicals'], 'equipment' => [Equipment::class, 'equipment'],
        'drill' => [Drill::class, 'emergency'], 'compliance' => [ComplianceItem::class, 'compliance'], 'contractor' => [Contractor::class, 'contractors'],
    ];

    public static function alias(Model $m): string
    {
        foreach (self::MAP as $k => [$class]) {
            if ($m instanceof $class) {
                return $k;
            }
        }
        abort(500, 'Unsupported attachable');
    }

    public static function resolve(Request $r): array
    {
        $d = $r->validate(['type' => 'required|in:'.implode(',', array_keys(self::MAP)), 'id' => 'required|integer']);
        [$class, $module] = self::MAP[$d['type']];
        $model = $class::findOrFail($d['id']);

        return [$model, $module];
    }

    private function canAttach(Model $m, string $module): bool
    {
        $u = auth()->user();
        if ($u->allows('create', $module) || $u->allows('update', $module)) {
            return true;
        }

        return $m instanceof Capa && $m->assigned_to === $u->id;
    }

    public function store(Request $r)
    {
        [$model, $module] = self::resolve($r);
        abort_unless($this->canAttach($model, $module), 403);
        $r->validate(['file' => 'required|file|max:10240|mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,csv,txt', 'caption' => 'nullable|string|max:150']);
        $f = $r->file('file');
        $model->attachments()->create([
            'user_id' => auth()->id(), 'path' => $f->store('attachments', 'local'), 'original_name' => $f->getClientOriginalName(),
            'mime' => $f->getClientMimeType(), 'size' => $f->getSize(), 'caption' => $r->input('caption'),
        ]);

        return back()->with('status', 'File uploaded.');
    }

    public function show(Attachment $attachment)
    {
        $owner = $attachment->attachable;   // site-scoped: null when it belongs to another site
        abort_unless($owner && Storage::disk('local')->exists($attachment->path), 404);
        $mod = collect(self::MAP)->first(fn ($v) => $owner instanceof $v[0])[1] ?? 'incidents';
        $this->allow('view', $mod);

        return response()->file(Storage::disk('local')->path($attachment->path), ['Content-Type' => $attachment->mime ?: 'application/octet-stream', 'Content-Disposition' => 'inline; filename="'.addslashes($attachment->original_name).'"']);
    }

    public function destroy(Attachment $attachment)
    {
        $owner = $attachment->attachable;
        abort_unless($owner, 404);
        $mod = collect(self::MAP)->first(fn ($v) => $owner instanceof $v[0])[1] ?? 'incidents';
        $this->allow('delete', $mod);
        $attachment->delete();

        return back()->with('status', 'File removed.');
    }
}
