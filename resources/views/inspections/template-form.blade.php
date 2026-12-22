@extends('layouts.app')
@section('title', $item ? 'Edit template' : 'New template')
@section('content')
<x-page-header :title="$item ? 'Edit template' : 'New checklist template'"><a href="{{ route('templates.index') }}" class="btn btn-light">Cancel</a></x-page-header>
<form method="POST" action="{{ $item ? route('templates.update', $item) : route('templates.store') }}" class="card grid gap-4 p-5 md:grid-cols-2">
    @csrf @if ($item) @method('PUT') @endif
    <x-field name="name" label="Name" :value="$item?->name" required />
    <x-field name="type" label="Type" type="select" :options="['inspection' => 'Inspection', 'audit' => 'Audit', 'pre_use' => 'Pre-use check']" :value="$item?->type ?? 'inspection'" :blank="false" />
    <x-field name="description" label="Description" :value="$item?->description" class="md:col-span-2" />
    <x-field name="items" label="Items — one per line:  Section :: Question :: critical (optional)" type="textarea" :rows="14" :value="$text" required class="md:col-span-2" hint="Example:  Fire safety :: Extinguishers accessible and tagged :: critical" />
    <x-field name="is_active" label="Active" type="bool" :value="$item?->is_active ?? true" />
    <div class="md:col-span-2"><button class="btn btn-primary">Save template</button></div>
</form>
@endsection
