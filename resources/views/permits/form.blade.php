@extends('layouts.app')
@section('title', $item ? 'Edit permit' : 'New permit')
@section('content')
@php
    $checklists = config('ehs.permit_checklists');
    $curType = old('type', $item->type ?? 'hot_work');
    $checked = collect($item?->checklist ?? [])->pluck('checked', 'text');
@endphp
<x-page-header :title="$item ? 'Edit '.$item->reference : 'New work permit'"><a href="{{ $item ? route('permits.show', $item) : route('permits.index') }}" class="btn btn-light">Cancel</a></x-page-header>
<form method="POST" action="{{ $item ? route('permits.update', $item) : route('permits.store') }}" class="card grid gap-4 p-5 md:grid-cols-2" x-data="{ type: '{{ $curType }}', lists: @js($checklists), done: @js($checked) }">
    @csrf @if ($item) @method('PUT') @endif
    <x-field name="type" label="Permit type" type="select" :options="config('ehs.permit_types')" :value="$curType" :blank="false" required x-model="type" />
    <x-field name="zone_id" label="Zone / location" type="select" :options="$zones" :value="$item?->zone_id" required />
    <x-field name="title" label="Work title" :value="$item?->title" required class="md:col-span-2" />
    <x-field name="description" label="Scope of work" type="textarea" :rows="3" :value="$item?->description" required class="md:col-span-2" />
    <x-field name="hazards" label="Identified hazards" type="textarea" :rows="2" :value="$item?->hazards" class="md:col-span-2" />
    <x-field name="valid_from" label="Valid from" type="datetime" :value="$item?->valid_from ?? now()" required />
    <x-field name="valid_to" label="Valid to" type="datetime" :value="$item?->valid_to ?? now()->addHours(8)" required />
    <x-field name="ppe" label="Required PPE" type="multi" :options="config('ehs.ppe')" :value="$item?->ppe ?? []" class="md:col-span-2" />
    <div class="md:col-span-2"><p class="label">Safety precautions (all must be confirmed before submitting)</p>
        <template x-for="(t, i) in lists[type]" :key="type + i"><label class="mb-1 flex min-h-[36px] items-start gap-2 text-sm"><input type="checkbox" :name="'checks[' + i + ']'" value="1" class="mt-0.5 h-5 w-5 shrink-0 accent-amber-500" :checked="done[t] === true"><span x-text="t"></span></label></template></div>
    <div class="grid gap-3 md:col-span-2 md:grid-cols-4 sm:grid-cols-2" x-show="type === 'confined_space'" x-cloak>
        <p class="label md:col-span-4">Atmospheric test (required — O₂ 19.5–23.5 %, LEL &lt; 10 %, H₂S &lt; 10 ppm, CO &lt; 35 ppm)</p>
        @foreach (['o2' => 'Oxygen %', 'lel' => 'LEL %', 'h2s' => 'H₂S ppm', 'co' => 'CO ppm'] as $k => $lbl)<x-field :name="'gas['.$k.']'" :label="$lbl" type="number" :value="$item?->gas_readings[$k] ?? null" step="any" min="0" />@endforeach
    </div>
    <div class="md:col-span-2"><button class="btn btn-primary">{{ $item ? 'Save permit' : 'Save as draft' }}</button></div>
</form>
@endsection
