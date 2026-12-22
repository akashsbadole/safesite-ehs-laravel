@extends('layouts.app')
@section('title', 'Inspections & Audits')
@section('content')
<x-page-header title="Inspections & Audits" subtitle="Run digital checklists on the floor. Failed items raise CAPA automatically.">
    <a href="{{ route('schedules.index') }}" class="btn btn-light btn-sm">📅 Schedules</a>
    <a href="{{ route('templates.index') }}" class="btn btn-light btn-sm">📋 Templates</a>
</x-page-header>
@allows('create', 'inspections')
<form method="POST" action="{{ route('inspections.start') }}" class="card mb-5 flex flex-wrap items-end gap-3 p-4">@csrf
    <div class="min-w-[220px] grow"><x-field name="template_id" label="Start an inspection" type="select" :options="$templates" :blank="false" required /></div>
    <div class="min-w-[180px]"><x-field name="zone_id" label="Zone" type="select" :options="$zones" /></div>
    <button class="btn btn-primary">▶ Start</button>
</form>
@endallows
<div class="card overflow-x-auto"><table class="w-full min-w-[700px]">
    <thead class="bg-slate-50"><tr><th class="th">#</th><th class="th">Checklist</th><th class="th">Zone</th><th class="th">Inspector</th><th class="th">Started</th><th class="th">Score</th><th class="th">Status</th></tr></thead>
    <tbody class="divide-y divide-slate-100">
    @forelse ($items as $i)
        <tr class="hover:bg-amber-50/40"><td class="td"><a class="font-semibold text-amber-700 hover:underline" href="{{ route('inspections.show', $i) }}">#{{ $i->id }}</a></td><td class="td">{{ $i->template->name }}</td><td class="td">{{ $i->zone?->name ?? '—' }}</td><td class="td">{{ $i->inspector?->name }}</td><td class="td">{{ $i->started_at->format('d M H:i') }}</td>
            <td class="td font-bold {{ $i->score !== null ? \App\Support\Ui::score($i->score) : '' }}">{{ $i->score !== null ? $i->score.'%' : '—' }}</td><td class="td"><x-badge :v="$i->status" /></td></tr>
    @empty<tr><td colspan="7" class="td py-10 text-center text-slate-500">No inspections yet.</td></tr>@endforelse
    </tbody></table></div>
<div class="mt-4">{{ $items->links() }}</div>
@endsection
