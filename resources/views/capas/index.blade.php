@extends('layouts.app')
@section('title', 'CAPA Actions')
@section('content')
<x-page-header title="Corrective & Preventive Actions" subtitle="Every hazard, finding and incident action — tracked to verified closure.">
    <div class="flex overflow-hidden rounded-lg border border-slate-300 bg-white text-sm font-semibold"><a href="{{ request()->fullUrlWithQuery(['view' => 'list']) }}" class="px-3 py-2 {{ ! $board ? 'bg-slate-900 text-white' : '' }}">List</a><a href="{{ request()->fullUrlWithQuery(['view' => 'board']) }}" class="px-3 py-2 {{ $board ? 'bg-slate-900 text-white' : '' }}">Board</a></div>
    @allows('export', 'capas')<a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-light btn-sm">⬇ CSV</a>@endallows
    @allows('create', 'capas')<a href="{{ route('capas.create') }}" class="btn btn-primary">＋ New action</a>@endallows
</x-page-header>
<form method="GET" class="card no-print mb-4 flex flex-wrap items-end gap-2 p-3">
    <input type="hidden" name="view" value="{{ $board ? 'board' : 'list' }}">
    <div class="grow sm:max-w-xs"><label class="label">Search</label><input name="q" value="{{ request('q') }}" class="input"></div>
    <div><label class="label">Severity</label><select name="severity" class="input"><option value="">All</option>@foreach (config('ehs.severities') as $k => $v)<option value="{{ $k }}" @selected(request('severity') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div><label class="label">Status</label><select name="status" class="input"><option value="">All</option>@foreach (config('ehs.capa_statuses') as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div><label class="label">Assignee</label><select name="assigned_to" class="input"><option value="">Anyone</option>@foreach ($users as $id => $n)<option value="{{ $id }}" @selected(request('assigned_to') == $id)>{{ $n }}</option>@endforeach</select></div>
    <div><label class="label">Zone</label><select name="zone_id" class="input"><option value="">All</option>@foreach ($zones as $id => $n)<option value="{{ $id }}" @selected(request('zone_id') == $id)>{{ $n }}</option>@endforeach</select></div>
    <label class="flex min-h-[40px] items-center gap-2 text-sm"><input type="checkbox" name="mine" value="1" class="h-4 w-4 accent-amber-500" @checked(request('mine'))> Mine</label>
    <label class="flex min-h-[40px] items-center gap-2 text-sm"><input type="checkbox" name="overdue" value="1" class="h-4 w-4 accent-amber-500" @checked(request('overdue'))> Overdue</label>
    <button class="btn btn-dark btn-sm">Filter</button><a href="{{ route('capas.index') }}" class="btn btn-light btn-sm">Reset</a>
</form>
@if ($board)
    <div class="grid gap-3 lg:grid-cols-4 sm:grid-cols-2">
        @foreach (config('ehs.capa_statuses') as $st => $label)
            @php $col = $items->where('status', $st); @endphp
            <section class="rounded-xl border-t-4 bg-slate-200/60 p-2 {{ ['open' => 'border-red-500', 'in_progress' => 'border-amber-500', 'pending_verification' => 'border-sky-500', 'closed' => 'border-emerald-500'][$st] }}">
                <h2 class="mb-2 flex items-center justify-between px-1 text-sm font-bold">{{ $label }}<span class="badge bg-white text-slate-700">{{ $col->count() }}</span></h2>
                <div class="space-y-2">
                    @forelse ($col as $c)
                        <a href="{{ route('capas.show', $c) }}" class="card block p-3 hover:shadow-md"><div class="flex justify-between"><span class="text-xs font-bold text-slate-500">{{ $c->reference }}</span><x-badge :v="$c->severity" /></div><p class="mt-1 text-sm font-semibold">{{ $c->title }}</p><p class="mt-1 text-xs text-slate-500">{{ $c->zone?->name }} · {{ $c->assignee?->name ?? 'Unassigned' }}</p><p class="mt-1 text-xs font-semibold {{ $c->isOverdue() ? 'text-red-600' : 'text-slate-500' }}">{{ $c->isOverdue() ? 'Overdue · ' : '' }}Due {{ $c->due_date->format('d M') }}</p></a>
                    @empty<p class="py-4 text-center text-xs text-slate-500">Nothing here</p>@endforelse
                </div>
            </section>
        @endforeach
    </div>
@else
    <div class="card scroll-table"><table class="w-full min-w-[760px]">
        <thead class="bg-slate-50"><tr><th class="th">Ref</th><th class="th">Action</th><th class="th">Severity</th><th class="th">Zone</th><th class="th">Assignee</th><th class="th">Due</th><th class="th">Status</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse ($items as $c)
            <tr class="hover:bg-amber-50/40"><td class="td font-semibold"><a class="text-amber-700 hover:underline" href="{{ route('capas.show', $c) }}">{{ $c->reference }}</a></td><td class="td">{{ \Illuminate\Support\Str::limit($c->title, 60) }}</td><td class="td"><x-badge :v="$c->severity" /></td><td class="td">{{ $c->zone?->name ?? '—' }}</td><td class="td">{{ $c->assignee?->name ?? '—' }}</td>
                <td class="td {{ $c->isOverdue() ? 'font-semibold text-red-600' : '' }}">{{ $c->due_date->format('d M Y') }}@if ($c->isOverdue())<x-badge tone="expired" class="ml-1">Overdue</x-badge>@endif</td><td class="td"><x-badge :v="$c->status" /></td></tr>
        @empty<tr><td colspan="7" class="td py-10 text-center text-slate-500">No actions match.</td></tr>@endforelse
        </tbody></table></div>
    <div class="mt-4">{{ $items->links() }}</div>
@endif
@endsection
