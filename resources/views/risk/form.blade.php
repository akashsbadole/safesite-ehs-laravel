@extends('layouts.app')
@section('title', $item ? 'Edit risk assessment' : 'New risk assessment')
@section('content')
<x-page-header :title="$item ? 'Edit '.$item->reference : 'New risk assessment'"><a href="{{ $item ? route('risk.show', $item) : route('risk.index') }}" class="btn btn-light">Cancel</a></x-page-header>
<form method="POST" action="{{ $item ? route('risk.update', $item) : route('risk.store') }}" class="space-y-4" x-data="{ steps: @js(old('steps', $steps)), add() { this.steps.push({ step: '', hazard: '', consequence: '', likelihood: 3, severity: 3, controls: '', residual_likelihood: 2, residual_severity: 2 }) } }">
    @csrf @if ($item) @method('PUT') @endif
    <div class="card grid gap-4 p-5 md:grid-cols-3">
        <x-field name="title" label="Task / activity" :value="$item?->title" required class="md:col-span-2" />
        <x-field name="zone_id" label="Zone" type="select" :options="$zones" :value="$item?->zone_id" />
        <x-field name="task_description" label="Task description" type="textarea" :rows="2" :value="$item?->task_description" class="md:col-span-3" />
        <x-field name="review_date" label="Review date" type="date" :value="$item?->review_date ?? now()->addYear()" required />
        <x-field name="permits_required" label="Permits required (comma separated)" :value="implode(', ', $item?->permits_required ?? [])" class="md:col-span-2" />
        <x-field name="ppe" label="Required PPE" type="multi" :options="config('ehs.ppe')" :value="$item?->ppe ?? []" class="md:col-span-3" />
        <x-field name="emergency_notes" label="Emergency arrangements" type="textarea" :rows="2" :value="$item?->emergency_notes" class="md:col-span-3" />
    </div>
    <template x-for="(s, i) in steps" :key="i">
        <div class="card grid gap-3 p-4 md:grid-cols-6">
            <div class="flex items-center justify-between md:col-span-6"><b x-text="'Step ' + (i + 1)"></b><button type="button" class="btn btn-light btn-sm" @click="steps.splice(i, 1)" x-show="steps.length > 1">Remove</button></div>
            <div class="md:col-span-3"><label class="label">Step</label><input class="input" :name="'steps[' + i + '][step]'" x-model="s.step" required></div>
            <div class="md:col-span-3"><label class="label">Hazard</label><input class="input" :name="'steps[' + i + '][hazard]'" x-model="s.hazard" required></div>
            <div class="md:col-span-6"><label class="label">Consequence</label><input class="input" :name="'steps[' + i + '][consequence]'" x-model="s.consequence"></div>
            <div><label class="label">Likelihood</label><select class="input" :name="'steps[' + i + '][likelihood]'" x-model.number="s.likelihood">@for ($n = 1; $n <= 5; $n++)<option value="{{ $n }}">{{ $n }}</option>@endfor</select></div>
            <div><label class="label">Severity</label><select class="input" :name="'steps[' + i + '][severity]'" x-model.number="s.severity">@for ($n = 1; $n <= 5; $n++)<option value="{{ $n }}">{{ $n }}</option>@endfor</select></div>
            <div class="flex items-end"><span class="badge text-sm" :class="s.likelihood * s.severity >= 17 ? 'bg-red-500 text-white' : s.likelihood * s.severity >= 10 ? 'bg-orange-500 text-white' : s.likelihood * s.severity >= 5 ? 'bg-amber-400' : 'bg-emerald-500 text-white'" x-text="'Inherent ' + (s.likelihood * s.severity)"></span></div>
            <div><label class="label">Residual L</label><select class="input" :name="'steps[' + i + '][residual_likelihood]'" x-model.number="s.residual_likelihood">@for ($n = 1; $n <= 5; $n++)<option value="{{ $n }}">{{ $n }}</option>@endfor</select></div>
            <div><label class="label">Residual S</label><select class="input" :name="'steps[' + i + '][residual_severity]'" x-model.number="s.residual_severity">@for ($n = 1; $n <= 5; $n++)<option value="{{ $n }}">{{ $n }}</option>@endfor</select></div>
            <div class="flex items-end"><span class="badge text-sm" :class="s.residual_likelihood * s.residual_severity >= 17 ? 'bg-red-500 text-white' : s.residual_likelihood * s.residual_severity >= 10 ? 'bg-orange-500 text-white' : s.residual_likelihood * s.residual_severity >= 5 ? 'bg-amber-400' : 'bg-emerald-500 text-white'" x-text="'Residual ' + (s.residual_likelihood * s.residual_severity)"></span></div>
            <div class="md:col-span-6"><label class="label">Controls — one per line as “Level: control” (Elimination, Substitution, Engineering, Administrative, PPE)</label><textarea class="input" rows="3" :name="'steps[' + i + '][controls]'" x-model="s.controls"></textarea></div>
        </div>
    </template>
    <div class="flex flex-wrap gap-2"><button type="button" class="btn btn-light" @click="add()">＋ Add step</button><button class="btn btn-primary">Save assessment</button></div>
</form>
@endsection
