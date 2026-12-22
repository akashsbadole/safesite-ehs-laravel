@extends('layouts.app')
@section('title', 'Permit-to-Work')
@section('content')
<x-page-header title="Permit-to-Work" subtitle="Hot work, confined space, LOTO, height, electrical and excavation permits with approval, gas checks and conflict detection.">
    @allows('create', 'permits')<a href="{{ route('permits.create') }}" class="btn btn-primary">＋ New permit</a>@endallows
</x-page-header>
<form method="GET" class="card no-print mb-4 flex flex-wrap items-end gap-2 p-3">
    <div><label class="label">Status</label><select name="status" class="input"><option value="">All</option>@foreach (config('ehs.permit_statuses') as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div><label class="label">Type</label><select name="type" class="input"><option value="">All</option>@foreach (config('ehs.permit_types') as $k => $v)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div><label class="label">Zone</label><select name="zone_id" class="input"><option value="">All</option>@foreach ($zones as $id => $n)<option value="{{ $id }}" @selected(request('zone_id') == $id)>{{ $n }}</option>@endforeach</select></div>
    <button class="btn btn-dark btn-sm">Filter</button><a href="{{ route('permits.index') }}" class="btn btn-light btn-sm">Reset</a>
</form>
<div class="card overflow-x-auto"><table class="w-full min-w-[780px]">
    <thead class="bg-slate-50"><tr><th class="th">Permit</th><th class="th">Type</th><th class="th">Work</th><th class="th">Zone</th><th class="th">Valid</th><th class="th">Requested by</th><th class="th">Status</th></tr></thead>
    <tbody class="divide-y divide-slate-100">
    @forelse ($items as $p)
        <tr class="hover:bg-amber-50/40"><td class="td"><a class="font-semibold text-amber-700 hover:underline" href="{{ route('permits.show', $p) }}">{{ $p->reference }}</a></td><td class="td">{{ $p->typeLabel() }}</td><td class="td">{{ \Illuminate\Support\Str::limit($p->title, 45) }}</td><td class="td">{{ $p->zone?->name }}</td>
            <td class="td text-xs">{{ $p->valid_from->format('d M H:i') }} → {{ $p->valid_to->format('d M H:i') }}@if ($p->isExpired())<x-badge tone="expired" class="ml-1">Expired</x-badge>@endif</td><td class="td">{{ $p->requester?->name }}</td><td class="td"><x-badge :v="$p->status" /></td></tr>
    @empty<tr><td colspan="7" class="td py-10 text-center text-slate-500">No permits.</td></tr>@endforelse
    </tbody></table></div>
<div class="mt-4">{{ $items->links() }}</div>
@endsection
