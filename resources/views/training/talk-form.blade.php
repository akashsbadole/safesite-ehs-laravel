@extends('layouts.app')
@section('title', $item ? 'Edit talk' : 'Record talk')
@section('content')
<x-page-header :title="$item ? 'Edit toolbox talk' : 'Record a toolbox talk'"><a href="{{ $item ? route('talks.show', $item) : route('talks.index') }}" class="btn btn-light">Cancel</a></x-page-header>
<form method="POST" action="{{ $item ? route('talks.update', $item) : route('talks.store') }}" class="card grid gap-4 p-5 md:grid-cols-2">
    @csrf @if ($item) @method('PUT') @endif
    <x-field name="topic" label="Topic" :value="$item?->topic" required class="md:col-span-2" />
    <x-field name="held_at" label="Held at" type="datetime" :value="$item?->held_at ?? now()" required />
    <x-field name="duration_min" label="Duration (min)" type="number" :value="$item?->duration_min ?? 10" required />
    <x-field name="zone_id" label="Zone" type="select" :options="$zones" :value="$item?->zone_id" />
    <x-field name="conducted_by" label="Conducted by" type="select" :options="$users" :value="$item?->conducted_by ?? auth()->id()" :blank="false" />
    <x-field name="key_points" label="Key points (one per line)" type="textarea" :rows="5" :value="implode(PHP_EOL, $item?->key_points ?? [])" class="md:col-span-2" />
    <x-field name="discussion" label="Discussion questions (one per line)" type="textarea" :rows="3" :value="implode(PHP_EOL, $item?->discussion ?? [])" class="md:col-span-2" />
    <x-field name="attendees" label="Attendance" type="multi" :options="$users" :value="$item ? $item->attendees->pluck('id')->all() : []" class="md:col-span-2" />
    <x-field name="notes" label="Notes" type="textarea" :rows="2" :value="$item?->notes" class="md:col-span-2" />
    <div class="md:col-span-2"><button class="btn btn-primary">Save talk</button></div>
</form>
@endsection
