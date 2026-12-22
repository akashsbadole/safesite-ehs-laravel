@extends('layouts.app')
@section('title', $i->reference)
@section('content')
<x-page-header :title="$i->reference.' — '.$i->title" :subtitle="$i->typeLabel().' · '.$i->occurred_at->format('d M Y H:i').' · '.($i->zone?->name ?? 'No zone').' · reported by '.($i->reporter?->name ?? '—')">
    <a href="{{ route('incidents.index') }}" class="btn btn-light">← Back</a>
    @allows('update', 'incidents')<a href="{{ route('incidents.edit', $i) }}" class="btn btn-dark">Edit</a>@endallows
    @allows('delete', 'incidents')<form method="POST" action="{{ route('incidents.destroy', $i) }}" onsubmit="return confirm('Delete this incident permanently?')">@csrf @method('DELETE')<button class="btn btn-danger">Delete</button></form>@endallows
</x-page-header>
<div class="grid gap-4 lg:grid-cols-3">
<div class="space-y-4 lg:col-span-2">
    <div class="card space-y-3 p-5 text-sm">
        <div class="flex flex-wrap gap-2"><x-badge :v="$i->type" /><x-badge :v="$i->severity" /><x-badge :v="$i->status" />@if ($i->is_recordable)<span class="badge bg-slate-800 text-white">OSHA-recordable</span>@endif @if ($i->lost_days)<span class="badge bg-red-100 text-red-700">{{ $i->lost_days }} lost day(s)</span>@endif</div>
        <div><p class="label">Description</p><p class="whitespace-pre-line">{{ $i->description }}</p></div>
        @if ($i->immediate_action)<div><p class="label">Immediate action</p><p class="whitespace-pre-line">{{ $i->immediate_action }}</p></div>@endif
        @if ($i->injured_person)<p><b>Injured:</b> {{ $i->injured_person }} @if ($i->body_part)({{ $i->body_part }})@endif</p>@endif
        @if ($i->witnesses)<div><p class="label">Witnesses</p><p class="whitespace-pre-line">{{ $i->witnesses }}</p></div>@endif
    </div>

    <form method="POST" action="{{ route('incidents.investigate', $i) }}" class="card space-y-4 p-5" x-data="rca()">
        @csrf @method('PATCH')
        <div class="flex flex-wrap items-center justify-between gap-2"><h2 class="text-lg font-bold">Investigation &amp; root cause</h2>
            @allows('ai', 'ai')<button type="button" class="btn btn-dark btn-sm" :disabled="busy" @click="ask()">✨ AI root-cause analysis</button>@endallows</div>
        <p class="text-xs" :class="err ? 'text-red-600' : 'text-slate-500'" x-text="err || note"></p>
        <div class="grid gap-4 md:grid-cols-3">
            <x-field name="status" label="Status" type="select" :options="config('ehs.incident_statuses')" :value="$i->status" :blank="false" />
            <x-field name="investigator_id" label="Investigator" type="select" :options="$users" :value="$i->investigator_id" />
            <x-field name="investigation_due" label="Investigation due" type="date" :value="$i->investigation_due" />
        </div>
        <div><label class="label">Root-cause category</label><select name="root_cause_category" class="input" x-ref="cat"><option value="">—</option>@foreach (config('ehs.root_causes') as $c)<option @selected(old('root_cause_category', $i->root_cause_category) === $c)>{{ $c }}</option>@endforeach</select></div>
        <div x-data="{ open: {{ count(array_filter($i->whys ?? [])) > 0 ? 'true' : 'false' }} }" class="rounded-xl border border-slate-200">
            <button type="button" class="flex w-full items-center justify-between px-3 py-2 text-left" @click="open = !open">
                <span class="label mb-0">5-Whys Root Cause Helper</span>
                <span class="text-xs font-semibold text-amber-700" x-text="open ? 'Hide' : 'Show 5 steps'"></span>
            </button>
            <div x-show="open" x-cloak class="space-y-2 border-t border-slate-200 p-3">
                <p class="text-xs text-slate-500">Ask "Why?" five times to drill into the root cause. Each step is saved as JSON.</p>
                @for ($n = 0; $n < 5; $n++)<input name="whys[]" class="input touch-target" placeholder="Why {{ $n + 1 }}?" value="{{ old('whys.'.$n, $i->whys[$n] ?? '') }}" data-why>@endfor
            </div>
        </div>
        <x-field name="root_cause" label="Root cause statement" type="textarea" :rows="2" :value="$i->root_cause" />
        <x-field name="contributing_factors" label="Contributing factors" type="textarea" :rows="2" :value="$i->contributing_factors" />
        <div x-show="actions.length" x-cloak class="rounded-lg bg-amber-50 p-3 text-sm"><p class="font-semibold">AI-suggested actions (create them as CAPA below):</p><ul class="list-disc pl-5"><template x-for="a in actions"><li x-text="a"></li></template></ul></div>
        @allows('update', 'incidents')<button class="btn btn-primary">Save investigation</button>@endallows
    </form>

    <div class="card p-5">
        <h2 class="mb-3 text-lg font-bold">Corrective &amp; preventive actions</h2>
        @forelse ($i->capas as $c)<a href="{{ route('capas.show', $c) }}" class="mb-2 flex items-center justify-between rounded-lg border border-slate-200 p-2 text-sm hover:bg-amber-50"><span><b>{{ $c->reference }}</b> {{ $c->title }}</span><span class="flex gap-1"><x-badge :v="$c->severity" /><x-badge :v="$c->status" /></span></a>@empty<p class="mb-3 text-sm text-slate-500">No actions raised yet.</p>@endforelse
        @allows('create', 'capas')
        <form method="POST" action="{{ route('incidents.capa', $i) }}" class="mt-3 grid gap-3 md:grid-cols-2">@csrf
            <x-field name="title" label="New action" class="md:col-span-2" required />
            <x-field name="severity" label="Priority" type="select" :options="config('ehs.severities')" value="medium" :blank="false" />
            <x-field name="assigned_to" label="Assign to" type="select" :options="$users" />
            <x-field name="due_date" label="Due date" type="date" :value="now()->addDays(14)->toDateString()" required />
            <x-field name="actions" label="Steps (one per line)" type="textarea" :rows="2" />
            <div class="md:col-span-2"><button class="btn btn-dark btn-sm">Create CAPA</button></div>
        </form>
        @endallows
    </div>
</div>
<div class="space-y-4">@include('partials.attachments', ['model' => $i, 'module' => 'incidents']) @include('partials.comments', ['model' => $i]) @include('partials.audit', ['model' => $i])</div>
</div>
@push('scripts')
<script>
function rca() {
    return { busy: false, err: '', note: '', actions: [],
        async ask() {
            this.busy = true; this.err = ''; this.note = ''; this.actions = [];
            try {
                const r = await fetch('{{ route('ai.run', 'rca') }}', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: JSON.stringify({ description: @js($i->title.'. '.$i->description), type: @js($i->typeLabel()), zone: @js($i->zone?->name) }) });
                const j = await r.json(); if (!r.ok) throw new Error(j.error || j.message || 'Request failed');
                const d = j.data;
                document.querySelectorAll('[data-why]').forEach((e, n) => e.value = (d.whys || [])[n] || '');
                this.$refs.cat.value = d.root_cause_category;
                document.querySelector('[name=root_cause]').value = d.root_cause;
                document.querySelector('[name=contributing_factors]').value = (d.contributing_factors || []).join('; ');
                this.actions = [...(d.corrective_actions || []), ...(d.preventive_actions || [])];
                const ta = document.getElementById('f_actions'); if (ta) ta.value = this.actions.join('\n');
                this.note = (j.offline ? 'Offline rule-based suggestion' : 'AI suggestion') + ' — review and edit, then save.';
            } catch (e) { this.err = e.message; }
            this.busy = false;
        } };
}
</script>
@endpush
@endsection
