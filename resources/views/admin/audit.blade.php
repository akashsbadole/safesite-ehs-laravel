@extends('layouts.app')
@section('title', 'Audit log')
@section('content')
<x-page-header title="Audit Log" subtitle="Immutable record of who created, changed or deleted what — for compliance and investigations." />
<form method="GET" class="card mb-4 flex flex-wrap items-end gap-2 p-3">
    <div><label class="label">User</label><select name="user_id" class="input"><option value="">Anyone</option>@foreach ($users as $id => $n)<option value="{{ $id }}" @selected(request('user_id') == $id)>{{ $n }}</option>@endforeach</select></div>
    <div><label class="label">Action</label><select name="action" class="input"><option value="">Any</option>@foreach (['created', 'updated', 'deleted'] as $a)<option @selected(request('action') === $a)>{{ $a }}</option>@endforeach</select></div>
    <div><label class="label">Record type</label><input name="type" value="{{ request('type') }}" class="input" placeholder="Incident, Capa, Permit…"></div>
    <button class="btn btn-dark btn-sm">Filter</button><a href="{{ route('audit.index') }}" class="btn btn-light btn-sm">Reset</a>
</form>
<div class="card overflow-x-auto"><table class="w-full min-w-[720px]">
    <thead class="bg-slate-50"><tr><th class="th">When</th><th class="th">User</th><th class="th">Action</th><th class="th">Record</th><th class="th">Changes</th><th class="th">IP</th></tr></thead>
    <tbody class="divide-y divide-slate-100">
    @foreach ($items as $l)<tr><td class="td whitespace-nowrap text-xs">{{ $l->created_at->format('d M Y H:i:s') }}</td><td class="td">{{ $l->user?->name ?? 'system' }}</td><td class="td"><x-badge :tone="['created' => 'valid', 'updated' => 'soon', 'deleted' => 'expired'][$l->action] ?? null">{{ $l->action }}</x-badge></td><td class="td">{{ $l->label() }}</td>
        <td class="td max-w-md text-xs text-slate-600">{{ $l->action === 'updated' && $l->changes ? collect($l->changes)->map(fn ($v, $k) => $k.': '.\Illuminate\Support\Str::limit(is_array($v) ? json_encode($v) : (string) $v, 40))->implode(' · ') : '' }}</td><td class="td text-xs">{{ $l->ip }}</td></tr>@endforeach
    </tbody></table></div>
<div class="mt-4">{{ $items->links() }}</div>
@endsection
