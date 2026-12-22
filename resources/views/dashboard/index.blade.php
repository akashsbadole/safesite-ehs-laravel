@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@php $s = $k['safety']; $c = $k['capa']; @endphp
<x-page-header title="EHS Command Dashboard" subtitle="{{ now()->format('l, d F Y') }}{{ $activeSite ? '' : ' · all sites' }}">
    @allows('create', 'incidents')<a href="{{ route('incidents.create') }}" class="btn btn-primary">🚨 Report incident</a>@endallows
    @allows('create', 'ai')<a href="{{ route('ai.photo.index') }}" class="btn btn-dark">📸 AI photo inspection</a>@endallows
    @allows('view', 'reports')<a href="{{ route('reports.index') }}" class="btn btn-light">📊 Reports</a>@endallows
</x-page-header>
<div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
    <x-kpi label="Days without LTI" :value="$s['days_since_lti'] ?? '—'" :sub="$s['days_since_lti'] === null ? 'No lost-time injury on record' : number_format($s['hours']).' hours worked (12m)'" tone="emerald" />
    <x-kpi label="TRIR (12 months)" :value="$s['trir'] ?? 'n/a'" :sub="$s['trir'] === null ? 'Add hours worked to calculate' : $s['recordables'].' recordables · per 200,000 h'" tone="amber" :href="$s['trir'] === null ? route('registry.index', 'work-hours') : route('reports.index')" />
    <x-kpi label="LTIFR (12 months)" :value="$s['ltifr'] ?? 'n/a'" :sub="$s['lti'].' LTI · severity rate '.($s['severity_rate'] ?? 'n/a')" tone="sky" />
    <x-kpi label="Open CAPA" :value="$c['open']" :sub="$c['overdue'].' overdue · on-time closure '.($c['on_time_pct'] === null ? 'n/a' : $c['on_time_pct'].'%')" :tone="$c['overdue'] ? 'red' : 'emerald'" :href="route('capas.index')" />
    <x-kpi label="Critical hazards open" :value="$c['critical_open']" sub="Needs same-day owner" :tone="$c['critical_open'] ? 'red' : 'emerald'" :href="route('capas.index', ['severity' => 'critical'])" />
    <x-kpi label="Inspection score (30d)" :value="$k['inspections']['avg_score'] === null ? '—' : $k['inspections']['avg_score'].'%'" :sub="$k['inspections']['done_30'].' completed · '.$k['inspections']['schedules_overdue'].' schedules overdue'" tone="amber" :href="route('inspections.index')" />
    <x-kpi label="Training compliance" :value="$k['training']['pct'] === null ? '—' : $k['training']['pct'].'%'" :sub="$k['training']['gaps'].' gaps · '.$k['training']['expired'].' missing/expired'" :tone="($k['training']['expired'] ?? 0) ? 'red' : 'emerald'" :href="route('training.index')" />
    <x-kpi label="Permits" :value="$k['permits']['active']" :sub="$k['permits']['pending'].' awaiting approval · '.$k['permits']['expired'].' expired open'" tone="sky" :href="route('permits.index')" />
</div>

<div class="mt-4 grid gap-4 lg:grid-cols-5">
    <section class="card p-4 lg:col-span-3"><h2 class="font-bold">Incidents &amp; near-misses — 12 months</h2>
        <x-bars :labels="$k['trend']['labels']" :series="[['name' => 'All events', 'color' => '#0f172a', 'values' => $k['trend']['incidents']], ['name' => 'Near-misses', 'color' => '#f59e0b', 'values' => $k['trend']['near_miss']]]" />
        <p class="mt-2 text-xs text-slate-500">Near-miss : injury ratio {{ $s['near_miss'] }} : {{ $s['injuries'] }} · Observations (30d): {{ $k['observations']['safe_30'] }} positive / {{ $k['observations']['unsafe_30'] }} unsafe</p></section>
    <section class="card p-4 lg:col-span-2"><h2 class="font-bold">Zone risk — open actions &amp; audit score</h2>
        <ul class="mt-3 space-y-3">@forelse ($k['zones'] as $z)
            <li><div class="mb-1 flex items-center justify-between text-sm"><span class="truncate font-semibold">{{ $z['zone'] }}</span><span class="flex items-center gap-2 text-xs">{{ $z['open'] }} open @if ($z['score'] !== null)<span class="badge {{ $z['score'] >= 80 ? 'bg-emerald-500' : ($z['score'] >= 60 ? 'bg-amber-500' : 'bg-red-500') }} text-white">{{ $z['score'] }}</span>@endif</span></div>
                <div class="flex h-3 overflow-hidden rounded bg-slate-100">@foreach (['critical' => 'bg-red-500', 'high' => 'bg-orange-500', 'medium' => 'bg-amber-400', 'low' => 'bg-emerald-500'] as $sev => $col)@if ($z[$sev])<div class="{{ $col }}" style="width: {{ $z[$sev] / max(1, collect($k['zones'])->max('open')) * 100 }}%" title="{{ $sev }}: {{ $z[$sev] }}"></div>@endif @endforeach</div></li>
        @empty<li class="text-sm text-slate-500">No zone data yet.</li>@endforelse</ul></section>
</div>

<div class="mt-4 grid gap-4 lg:grid-cols-2">
    <section class="card p-4" x-data="{ busy: false, out: null, err: '', offline: false }">
        <div class="flex flex-wrap items-center justify-between gap-2"><h2 class="font-bold">🤖 Insights &amp; recommended actions</h2>
            @allows('ai', 'ai')<button class="btn btn-dark btn-sm" :disabled="busy" @click="busy = true; err = ''; out = null;
                fetch('{{ route('ai.run', 'insights') }}', {method: 'POST', headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content}, body: '{}'})
                .then(r => r.json().then(j => ({ok: r.ok, j}))).then(({ok, j}) => { if (!ok) { err = j.error || 'Failed'; return; } out = j.data; offline = j.offline; }).catch(() => err = 'Request failed').finally(() => busy = false)">✨ AI briefing</button>@endallows</div>
        <p class="mt-2 text-sm text-red-600" x-show="err" x-text="err"></p>
        <div x-show="out" x-cloak class="mt-3 rounded-lg bg-violet-50 p-3 text-sm"><p class="font-semibold" x-text="out && out.headline"></p><ol class="mt-1 list-decimal pl-5"><template x-for="p in (out ? out.priorities : [])"><li x-text="p"></li></template></ol><p class="mt-1 text-xs text-slate-500" x-show="offline">Offline briefing (no AI key).</p></div>
        <ul class="mt-3 space-y-2">@foreach ($insights as $i)
            <li class="rounded-lg border-l-4 bg-slate-50 p-2 text-sm {{ ['risk' => 'border-red-500', 'warn' => 'border-amber-400', 'ok' => 'border-emerald-500'][$i['tone']] }}"><p class="font-semibold">{{ $i['title'] }}</p><p class="text-slate-600">{{ $i['detail'] }}</p><p class="text-xs text-slate-500">→ {{ $i['action'] }} @if ($i['url'])<a href="{{ $i['url'] }}" class="font-semibold text-amber-700 hover:underline">Open</a>@endif</p></li>@endforeach</ul></section>
    <section class="card p-4"><div class="flex items-center justify-between"><h2 class="font-bold">Urgent actions (critical / high)</h2><a href="{{ route('capas.index') }}" class="text-sm font-semibold text-amber-700 hover:underline">All →</a></div>
        <ul class="mt-3 space-y-2">@forelse ($c['urgent'] as $x)
            <li><a href="{{ route('capas.show', $x) }}" class="flex items-center gap-2 rounded-lg border border-slate-200 p-2 text-sm hover:bg-amber-50"><x-badge :v="$x->severity" /><span class="min-w-0 flex-1"><b class="block truncate">{{ $x->title }}</b><span class="text-xs text-slate-500">{{ $x->reference }} · {{ $x->zone?->name }} · {{ $x->assignee?->name ?? 'unassigned' }}</span></span><span class="text-xs font-bold {{ $x->isOverdue() ? 'text-red-600' : 'text-slate-500' }}">{{ $x->isOverdue() ? 'Overdue' : $x->due_date->format('d M') }}</span></a></li>
        @empty<li class="py-4 text-center text-sm text-emerald-700">No open critical or high actions.</li>@endforelse</ul></section>
    <section class="card p-4"><div class="flex items-center justify-between"><h2 class="font-bold">Recent incidents</h2><a href="{{ route('incidents.index') }}" class="text-sm font-semibold text-amber-700 hover:underline">All →</a></div>
        <ul class="mt-3 divide-y divide-slate-100">@forelse ($recentIncidents as $i)<li><a href="{{ route('incidents.show', $i) }}" class="flex items-center gap-2 py-2 text-sm hover:bg-amber-50"><x-badge :v="$i->type" /><span class="min-w-0 flex-1 truncate">{{ $i->title }}</span><span class="text-xs text-slate-500">{{ $i->occurred_at->format('d M') }}</span></a></li>@empty<li class="py-4 text-center text-sm text-slate-500">No incidents.</li>@endforelse</ul></section>
    <section class="card p-4"><h2 class="font-bold">Compliance &amp; readiness</h2>
        <div class="mt-3 grid grid-cols-2 gap-3 text-center text-sm">
            <a href="{{ route('registry.index', 'compliance') }}" class="rounded-lg border border-slate-200 p-3 hover:bg-amber-50"><p class="text-2xl font-extrabold {{ $k['compliance']['expired'] ? 'text-red-600' : '' }}">{{ $k['compliance']['expired'] }}</p>Licences expired · {{ $k['compliance']['soon'] }} due soon</a>
            <a href="{{ route('registry.index', 'equipment') }}" class="rounded-lg border border-slate-200 p-3 hover:bg-amber-50"><p class="text-2xl font-extrabold {{ $k['equipment']['overdue'] ? 'text-red-600' : '' }}">{{ $k['equipment']['overdue'] }}</p>Equipment overdue · {{ $k['equipment']['soon'] }} due soon</a>
            <a href="{{ route('registry.index', 'chemicals') }}" class="rounded-lg border border-slate-200 p-3 hover:bg-amber-50"><p class="text-2xl font-extrabold {{ count($k['chemicals']['conflicts']) ? 'text-red-600' : '' }}">{{ count($k['chemicals']['conflicts']) }}</p>Chemical conflicts · {{ $k['chemicals']['sds_due'] }} SDS due</a>
            <a href="{{ route('registry.index', 'drills') }}" class="rounded-lg border border-slate-200 p-3 hover:bg-amber-50"><p class="text-2xl font-extrabold {{ $k['drills']['overdue'] ? 'text-amber-600' : 'text-emerald-600' }}">{{ $k['drills']['days'] ?? '—' }}</p>days since last drill</a></div>
        @if ($livePermits->count())<p class="mb-1 mt-4 text-xs font-bold uppercase text-slate-500">Live permits</p>@foreach ($livePermits as $p)<a href="{{ route('permits.show', $p) }}" class="flex items-center justify-between py-1 text-sm hover:underline"><span>{{ $p->reference }} · {{ $p->typeLabel() }} · {{ $p->zone?->name }}</span><x-badge :v="$p->status" /></a>@endforeach @endif</section>
</div>
@endsection
