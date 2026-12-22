@extends('layouts.app')
@section('title', $item ? 'Edit incident' : 'Report incident')
@section('content')
<x-page-header :title="$item ? 'Edit '.$item->reference : 'Report an incident or near-miss'"><a href="{{ $item ? route('incidents.show', $item) : route('incidents.index') }}" class="btn btn-light">Cancel</a></x-page-header>
<form method="POST" action="{{ $item ? route('incidents.update', $item) : route('incidents.store') }}" class="card grid gap-4 p-5 md:grid-cols-2" x-data="{ type: '{{ old('type', $item->type ?? 'near_miss') }}' }">
    @csrf @if ($item) @method('PUT') @endif
    <x-field name="type" label="Type" type="select" :options="config('ehs.incident_types')" :value="$item?->type ?? 'near_miss'" :blank="false" required x-model="type" />
    <x-field name="severity" label="Severity (potential or actual)" type="select" :options="config('ehs.severities')" :value="$item?->severity ?? 'medium'" :blank="false" required />
    <x-field name="occurred_at" label="Date & time" type="datetime" :value="$item?->occurred_at ?? now()" required />
    <x-field name="zone_id" label="Zone" type="select" :options="$zones" :value="$item?->zone_id" />
    <x-field name="title" label="Short title" :value="$item?->title" required class="md:col-span-2" />
    <x-field name="description" label="What happened?" type="textarea" :rows="5" :value="$item?->description" required class="md:col-span-2" />
    <x-field name="immediate_action" label="Immediate action taken" type="textarea" :value="$item?->immediate_action" class="md:col-span-2" />
    <div class="grid gap-4 md:col-span-2 md:grid-cols-3" x-show="['first_aid','medical_treatment','lost_time'].includes(type)" x-cloak>
        <x-field name="injured_person" label="Injured person" :value="$item?->injured_person" />
        <x-field name="body_part" label="Body part" :value="$item?->body_part" />
        <x-field name="lost_days" label="Lost days (LTI)" type="number" :value="$item?->lost_days ?? 0" min="0" />
    </div>
    <x-field name="witnesses" label="Witnesses" type="textarea" :rows="2" :value="$item?->witnesses" class="md:col-span-2" />
    @unless ($item)<label class="flex items-center gap-2 text-sm font-medium md:col-span-2"><input type="checkbox" name="raise_capa" value="1" class="h-5 w-5 accent-amber-500" @checked(old('raise_capa'))> Raise a CAPA action for this report</label>@endunless
    <div class="md:col-span-2"><button class="btn btn-primary">{{ $item ? 'Save changes' : 'Submit report' }}</button> <span class="ml-2 text-xs text-slate-500">You can attach photos on the next screen.</span></div>
</form>
@endsection
