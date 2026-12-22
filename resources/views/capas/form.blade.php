@extends('layouts.app')
@section('title', $item ? 'Edit action' : 'New action')
@section('content')
<x-page-header :title="$item ? 'Edit '.$item->reference : 'New corrective / preventive action'"><a href="{{ $item ? route('capas.show', $item) : route('capas.index') }}" class="btn btn-light">Cancel</a></x-page-header>
<form method="POST" action="{{ $item ? route('capas.update', $item) : route('capas.store') }}" class="card grid gap-4 p-5 md:grid-cols-2">
    @csrf @if ($item) @method('PUT') @endif
    <x-field name="title" label="Title" :value="$item?->title" required class="md:col-span-2" />
    <x-field name="description" label="Description" type="textarea" :rows="3" :value="$item?->description" class="md:col-span-2" />
    <x-field name="category" label="Category" type="select" :options="config('ehs.hazard_categories')" :value="$item?->category" />
    <x-field name="severity" label="Severity" type="select" :options="config('ehs.severities')" :value="$item?->severity ?? 'medium'" :blank="false" required />
    <x-field name="zone_id" label="Zone" type="select" :options="$zones" :value="$item?->zone_id" />
    <x-field name="assigned_to" label="Assign to" type="select" :options="$users" :value="$item?->assigned_to" />
    <x-field name="due_date" label="Due date" type="date" :value="$item?->due_date ?? now()->addDays(7)" required />
    <x-field name="actions" label="Action steps (one per line)" type="textarea" :rows="4" :value="$item ? implode(PHP_EOL, $item->actions ?? []) : ''" class="md:col-span-2" />
    <div class="md:col-span-2"><button class="btn btn-primary">{{ $item ? 'Save changes' : 'Create action' }}</button></div>
</form>
@endsection
