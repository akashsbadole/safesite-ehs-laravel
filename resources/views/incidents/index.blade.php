@extends('layouts.app')
@section('title', 'Incidents')
@section('content')
<x-page-header title="Incidents & Near-Misses" subtitle="Report, investigate and close — with root cause, recordability and linked CAPA.">
    @allows('export', 'incidents')<a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-light btn-sm">⬇ CSV</a>@endallows
    @allows('create', 'incidents')<a href="{{ route('incidents.create') }}" class="btn btn-primary">＋ Report incident</a>@endallows
</x-page-header>
<form method="GET" class="card no-print mb-4 flex flex-wrap items-end gap-2 p-3">
    <div class="grow sm:max-w-xs"><label class="label">Search</label><input name="q" value="{{ request('q') }}" class="input" placeholder="Title, reference…"></div>
    <div><label class="label">Type</label><select name="type" class="input"><option value="">All</option>@foreach (config('ehs.incident_types') as $k => $v)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div><label class="label">Severity</label><select name="severity" class="input"><option value="">All</option>@foreach (config('ehs.severities') as $k => $v)<option value="{{ $k }}" @selected(request('severity') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div><label class="label">Status</label><select name="status" class="input"><option value="">All</option>@foreach (config('ehs.incident_statuses') as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div><label class="label">Zone</label><select name="zone_id" class="input"><option value="">All</option>@foreach ($zones as $id => $n)<option value="{{ $id }}" @selected(request('zone_id') == $id)>{{ $n }}</option>@endforeach</select></div>
    <button class="btn btn-dark btn-sm">Filter</button><a href="{{ route('incidents.index') }}" class="btn btn-light btn-sm">Reset</a>
</form>
<div class="card overflow-x-auto"><table class="w-full min-w-[760px]">
    <thead class="bg-slate-50"><tr><th class="th">Ref</th><th class="th">Date</th><th class="th">Type</th><th class="th">Title</th><th class="th">Zone</th><th class="th">Severity</th><th class="th">Status</th></tr></thead>
    <tbody class="divide-y divide-slate-100">
    @forelse ($items as $i)
        <tr class="hover:bg-amber-50/40"><td class="td font-semibold"><a class="text-amber-700 hover:underline" href="{{ route('incidents.show', $i) }}">{{ $i->reference }}</a></td><td class="td">{{ $i->occurred_at->format('d M Y H:i') }}</td>
            <td class="td"><x-badge :v="$i->type" />@if ($i->is_recordable)<span class="badge ml-1 bg-slate-800 text-white">Recordable</span>@endif</td><td class="td">{{ \Illuminate\Support\Str::limit($i->title, 60) }}</td><td class="td">{{ $i->zone?->name ?? '—' }}</td><td class="td"><x-badge :v="$i->severity" /></td><td class="td"><x-badge :v="$i->status" /></td></tr>
    @empty
        <tr><td colspan="7" class="td py-10 text-center text-slate-500">No incidents found.</td></tr>
    @endforelse
    </tbody></table></div>
<div class="mt-4">{{ $items->links() }}</div>
@endsection
