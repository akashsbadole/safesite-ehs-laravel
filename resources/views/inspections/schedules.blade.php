@extends('layouts.app')
@section('title', 'Inspection schedules')
@section('content')
<x-page-header title="Recurring Inspection Schedules" subtitle="Daily, weekly, monthly or quarterly checks — with owners and overdue tracking."><a href="{{ route('inspections.index') }}" class="btn btn-light btn-sm">← Inspections</a></x-page-header>
@allows('create', 'schedules')
<form method="POST" action="{{ route('schedules.store') }}" class="card mb-5 grid gap-3 p-4 md:grid-cols-5">@csrf
    <x-field name="template_id" label="Checklist" type="select" :options="$templates" :blank="false" required />
    <x-field name="zone_id" label="Zone" type="select" :options="$zones" />
    <x-field name="assigned_to" label="Assigned to" type="select" :options="$users" />
    <x-field name="frequency" label="Frequency" type="select" :options="config('ehs.check_frequencies')" :blank="false" required />
    <x-field name="next_due" label="First due" type="date" :value="now()->toDateString()" required />
    <div class="md:col-span-5"><button class="btn btn-primary btn-sm">Add schedule</button></div>
</form>
@endallows
<div class="card overflow-x-auto"><table class="w-full min-w-[700px]">
    <thead class="bg-slate-50"><tr><th class="th">Checklist</th><th class="th">Zone</th><th class="th">Owner</th><th class="th">Frequency</th><th class="th">Next due</th><th class="th"></th></tr></thead>
    <tbody class="divide-y divide-slate-100">
    @forelse ($items as $s)
        <tr class="{{ ! $s->is_active ? 'opacity-50' : '' }}"><td class="td font-semibold">{{ $s->template->name }}</td><td class="td">{{ $s->zone?->name ?? '—' }}</td><td class="td">{{ $s->assignee?->name ?? '—' }}</td><td class="td">{{ config('ehs.check_frequencies')[$s->frequency] }}</td><td class="td">@include('partials.expiry', ['date' => $s->next_due, 'soon' => 2])</td>
            <td class="td"><div class="flex justify-end gap-1">
                @allows('create', 'inspections')<form method="POST" action="{{ route('inspections.start') }}">@csrf<input type="hidden" name="template_id" value="{{ $s->template_id }}"><input type="hidden" name="zone_id" value="{{ $s->zone_id }}"><input type="hidden" name="schedule_id" value="{{ $s->id }}"><button class="btn btn-primary btn-sm">Run now</button></form>@endallows
                @allows('update', 'schedules')<form method="POST" action="{{ route('schedules.toggle', $s) }}">@csrf<button class="btn btn-light btn-sm">{{ $s->is_active ? 'Pause' : 'Resume' }}</button></form>@endallows
                @allows('delete', 'schedules')<form method="POST" action="{{ route('schedules.destroy', $s) }}" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="btn btn-light btn-sm">✕</button></form>@endallows</div></td></tr>
    @empty<tr><td colspan="6" class="td py-8 text-center text-slate-500">No schedules.</td></tr>@endforelse
    </tbody></table></div>
@endsection
