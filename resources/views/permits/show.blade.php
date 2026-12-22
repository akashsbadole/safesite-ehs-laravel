@extends('layouts.app')
@section('title', $p->reference)
@section('content')
@php $u = auth()->user(); $owner = $p->requested_by === $u->id; @endphp
<x-page-header :title="$p->reference.' — '.$p->title" :subtitle="$p->typeLabel().' · '.($p->zone?->name ?? '—')">
    <a href="{{ route('permits.index') }}" class="btn btn-light">← Back</a>
    <button onclick="window.print()" class="btn btn-light">🖨 Print permit</button>
    @if (in_array($p->status, ['draft', 'rejected']) && ($owner || $u->allows('update', 'permits')))<a href="{{ route('permits.edit', $p) }}" class="btn btn-dark">Edit</a>@endif
    @allows('delete', 'permits')<form method="POST" action="{{ route('permits.destroy', $p) }}" onsubmit="return confirm('Delete permit?')">@csrf @method('DELETE')<button class="btn btn-danger">Delete</button></form>@endallows
</x-page-header>
<div class="grid gap-4 lg:grid-cols-3">
<div class="space-y-4 lg:col-span-2">
    @if ($conflicts->count())<div class="rounded-xl border border-red-300 bg-red-50 p-4 text-sm text-red-900"><p class="font-bold">⚠ Simultaneous-operations conflict</p>@foreach ($conflicts as $c)<p>{{ $c->reference }} ({{ $c->typeLabel() }}) overlaps in this zone: {{ $c->valid_from->format('d M H:i') }} → {{ $c->valid_to->format('d M H:i') }}</p>@endforeach</div>@endif
    @if ($gasWarnings)<div class="rounded-xl border border-red-300 bg-red-50 p-4 text-sm font-semibold text-red-900">@foreach ($gasWarnings as $w)<p>⚠ {{ $w }}</p>@endforeach<p class="mt-1 font-normal">This permit cannot be approved until readings are within limits.</p></div>@endif
    @if ($p->isExpired())<div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm font-semibold text-amber-900">This permit is past its valid-to time. Stop work and close it out.</div>@endif
    <div class="card space-y-3 p-5 text-sm">
        <div class="flex flex-wrap gap-2"><x-badge :v="$p->status" /><span class="badge bg-slate-100 text-slate-700">{{ $p->valid_from->format('d M Y H:i') }} → {{ $p->valid_to->format('d M Y H:i') }}</span></div>
        <div><p class="label">Scope</p><p class="whitespace-pre-line">{{ $p->description }}</p></div>
        @if ($p->hazards)<div><p class="label">Hazards</p><p class="whitespace-pre-line">{{ $p->hazards }}</p></div>@endif
        @if ($p->ppe)<p class="flex flex-wrap gap-1.5"><b class="label !mb-0 self-center">PPE</b>@foreach ($p->ppe as $x)<span class="badge bg-amber-100 text-amber-800">⛑ {{ $x }}</span>@endforeach</p>@endif
        <div><p class="label">Precautions</p><ul class="space-y-1">@foreach ($p->checklist ?? [] as $c)<li>{{ $c['checked'] ? '☑' : '☐' }} {{ $c['text'] }}</li>@endforeach</ul></div>
        @if ($p->gas_readings)<div><p class="label">Gas readings</p><p>@foreach ($p->gas_readings as $k => $v)<span class="badge mr-1 bg-slate-100">{{ strtoupper($k) }}: {{ $v }}</span>@endforeach</p></div>@endif
        <p class="text-xs text-slate-500">Requested by {{ $p->requester?->name }}@if ($p->approver) · approved by {{ $p->approver->name }}@endif @if ($p->closed_at) · closed {{ $p->closed_at->format('d M H:i') }}@endif</p>
        @if ($p->rejection_reason)<p class="rounded-lg bg-red-50 p-2 text-red-800"><b>Rejected:</b> {{ $p->rejection_reason }}</p>@endif
        @if ($p->closeout_notes)<p class="rounded-lg bg-slate-50 p-2"><b>Close-out:</b> {{ $p->closeout_notes }}</p>@endif
        @if (!empty($p->closeout_checklist))
            <div class="rounded-lg bg-emerald-50 p-2 text-sm"><p class="font-semibold text-emerald-900">Handback checklist</p><ul class="mt-1 list-disc pl-5 text-emerald-900">@foreach ($p->closeout_checklist as $item)<li>{{ $item }}</li>@endforeach</ul></div>
        @endif
        @if (!empty($p->gas_readings_log))
            <details class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                <summary class="cursor-pointer text-sm font-semibold">Gas readings history ({{ count($p->gas_readings_log) }})</summary>
                <ul class="mt-2 space-y-1 text-xs text-slate-600">
                    @foreach (array_reverse($p->gas_readings_log) as $log)
                        <li><span class="font-semibold">{{ $log['at'] ?? '' }}</span> — {{ $log['stage'] ?? '' }} — @foreach (($log['readings'] ?? []) as $gk => $gv)<span class="badge mr-1 bg-white">{{ strtoupper($gk) }}: {{ $gv }}</span>@endforeach</li>
                    @endforeach
                </ul>
            </details>
        @endif
    </div>
    <div class="card no-print space-y-3 p-5"><h2 class="font-bold">Workflow</h2>
        @if ($p->status === 'draft' && ($owner || $u->allows('update', 'permits')))<form method="POST" action="{{ route('permits.transition', [$p, 'submit']) }}">@csrf<button class="btn btn-primary">Submit for approval</button></form>@endif
        @if ($p->status === 'pending')
            @allows('approve', 'permits')
                <form method="POST" action="{{ route('permits.transition', [$p, 'approve']) }}" class="space-y-2">@csrf
                    @if ($conflicts->count())<label class="flex items-center gap-2 text-sm font-semibold text-red-700"><input type="checkbox" name="ack_conflict" value="1" class="h-5 w-5 accent-red-600"> I have reviewed the simultaneous-operations conflict</label>@endif
                    <button class="btn btn-success">✓ Approve permit</button></form>
                <form method="POST" action="{{ route('permits.transition', [$p, 'reject']) }}" class="flex flex-wrap gap-2">@csrf<input name="rejection_reason" class="input sm:w-80" placeholder="Reason for rejection" required><button class="btn btn-light">Reject</button></form>
            @else<p class="text-sm text-slate-600">Waiting for a supervisor / manager to approve.</p>@endallows
        @endif
        @if ($p->status === 'approved' && ($owner || $u->allows('update', 'permits')))<form method="POST" action="{{ route('permits.transition', [$p, 'activate']) }}">@csrf<button class="btn btn-dark">▶ Start work (activate)</button></form>@endif
        @if (in_array($p->status, ['active', 'approved']) && ($owner || $u->allows('update', 'permits')))
            <form method="POST" action="{{ route('permits.transition', [$p, 'close']) }}" class="space-y-3 rounded-xl border border-slate-200 p-3">@csrf
                <p class="text-sm font-semibold">Close out / handback</p>
                <input name="closeout_notes" class="input" placeholder="Close-out notes: work complete, area cleared, isolations removed" required>
                <div class="space-y-1 text-sm">
                    <p class="label mb-1">Handback checklist (optional)</p>
                    @foreach (['Work complete and area made safe','Isolations removed / LOTO cleared','Tools and materials removed','Guards/barriers restored','Housekeeping completed'] as $item)
                        <label class="flex items-center gap-2"><input type="checkbox" name="closeout_checklist[]" value="{{ $item }}" class="h-4 w-4 accent-emerald-600"> {{ $item }}</label>
                    @endforeach
                </div>
                @if ($p->type === 'confined_space')
                    <div class="space-y-2">
                        <p class="label mb-1">Final gas readings (optional snapshot)</p>
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                            @foreach (['o2' => 'O2 %', 'lel' => 'LEL %', 'h2s' => 'H2S ppm', 'co' => 'CO ppm'] as $k => $label)
                                <div><label class="text-xs text-slate-500">{{ $label }}</label><input name="gas[{{ $k }}]" class="input" type="number" step="any" min="0" placeholder="{{ $label }}"></div>
                            @endforeach
                        </div>
                    </div>
                @endif
                <button class="btn btn-light">Close out permit</button>
            </form>
        @endif
    </div>
</div>
<div class="space-y-4">@include('partials.attachments', ['model' => $p, 'module' => 'permits']) @include('partials.comments', ['model' => $p]) @include('partials.audit', ['model' => $p])</div>
</div>
@endsection
