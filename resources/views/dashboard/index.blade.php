@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@php
    $s = $k['safety']; $c = $k['capa'];
    $score = $k['inspections']['avg_score'];
    $completion = $k['inspections']['completion_pct'];
    $pulse = ($c['critical_open'] > 0 || $c['overdue'] > 0) ? ['label' => 'Attention needed', 'dot' => 'bg-red-400', 'ring' => 'ring-red-400/30', 'text' => 'text-red-200'] : (($score !== null && $score < 80) || ($completion !== null && $completion < 80) ? ['label' => 'Watch closely', 'dot' => 'bg-amber-400', 'ring' => 'ring-amber-400/30', 'text' => 'text-amber-200'] : ['label' => 'Operations stable', 'dot' => 'bg-emerald-400', 'ring' => 'ring-emerald-400/30', 'text' => 'text-emerald-200']);
@endphp

{{-- Command hero --}}
<section class="dash-hero">
    <div class="dash-hero-grid"></div>
    <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div class="max-w-2xl">
            <div class="flex flex-wrap items-center gap-2">
                <span class="stat-pill border-white/10 bg-white/5 text-slate-200">EHS Command Center</span>
                <span class="stat-pill border-white/10 bg-white/5 {{ $pulse['text'] }}">
                    <span class="relative flex h-2 w-2"><span class="absolute inline-flex h-full w-full animate-ping rounded-full {{ $pulse['dot'] }} opacity-75"></span><span class="relative inline-flex h-2 w-2 rounded-full {{ $pulse['dot'] }} ring-4 {{ $pulse['ring'] }}"></span></span>
                    {{ $pulse['label'] }}
                </span>
            </div>
            <h1 class="mt-4 text-3xl font-black tracking-tight text-white sm:text-4xl">Safety performance, <span class="text-amber-400">in real time.</span></h1>
            <p class="mt-2 max-w-xl text-sm leading-relaxed text-slate-300 sm:text-base">{{ now()->format('l, d F Y') }} · {{ $activeSite ? 'Selected site view' : 'All sites' }}. Monitor risk, close actions, and keep every shift audit-ready.</p>
            <div class="mt-5 flex flex-wrap items-center gap-2">
                @allows('create', 'incidents')<a href="{{ route('incidents.create') }}" class="btn btn-primary">⚡ Report incident</a>@endallows
                @allows('create', 'ai')<a href="{{ route('ai.photo.index') }}" class="btn border border-white/15 bg-white/10 text-white hover:bg-white/15">📷 AI photo inspection</a>@endallows
                @allows('view', 'reports')<a href="{{ route('reports.index') }}" class="btn border border-white/10 bg-transparent text-slate-200 hover:bg-white/5">📈 Reports</a>@endallows
            </div>
        </div>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:w-[420px]">
            <div class="rounded-xl border border-white/10 bg-white/5 p-3 backdrop-blur">
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">Open CAPA</p>
                <p class="mt-2 text-2xl font-black text-white">{{ $c['open'] }}</p>
                <p class="mt-1 text-xs {{ $c['overdue'] ? 'text-red-300' : 'text-emerald-300' }}">{{ $c['overdue'] }} overdue</p>
            </div>
            <div class="rounded-xl border border-white/10 bg-white/5 p-3 backdrop-blur">
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">Avg score</p>
                <p class="mt-2 text-2xl font-black text-white">{{ $score === null ? '—' : $score.'%' }}</p>
                <p class="mt-1 text-xs text-slate-300">{{ $k['inspections']['done_30'] }} done / 30d</p>
            </div>
            <div class="col-span-2 rounded-xl border border-white/10 bg-white/5 p-3 backdrop-blur sm:col-span-1">
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">Permits live</p>
                <p class="mt-2 text-2xl font-black text-white">{{ $k['permits']['active'] }}</p>
                <p class="mt-1 text-xs text-amber-200">{{ $k['permits']['pending'] }} awaiting approval</p>
            </div>
        </div>
    </div>
</section>

{{-- KPIs --}}
<section class="mt-5">
    <div class="mb-3 flex items-end justify-between gap-3">
        <div>
            <p class="panel-kicker">Key indicators</p>
            <h2 class="mt-1 text-lg font-bold tracking-tight text-slate-900">What needs your attention</h2>
        </div>
        <p class="hidden text-xs text-slate-500 sm:block">Live from your site data</p>
    </div>
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-kpi label="Safe Man-Hours (12m)" :value="number_format($s['hours'])" :sub="$s['hours'] > 0 ? 'Logged work hours (rolling 12 months)' : 'Add hours worked to calculate rates'" tone="emerald" :href="route('registry.index', 'work-hours')" />
        <x-kpi label="Days without LTI" :value="$s['days_since_lti'] ?? '—'" :sub="$s['days_since_lti'] === null ? 'No lost-time injury on record' : $s['lti'].' LTI in last 12 months'" tone="emerald" />
        <x-kpi label="Average Site Safety Score (30d)" :value="$k['inspections']['avg_score'] === null ? '—' : $k['inspections']['avg_score'].'%'" :sub="$k['inspections']['done_30'].' inspections completed'" tone="amber" :href="route('inspections.index')" />
        <x-kpi label="Open Critical Hazards" :value="$c['critical_open']" sub="Needs same-day owner" :tone="$c['critical_open'] ? 'red' : 'emerald'" :href="route('capas.index', ['severity' => 'critical'])" />
        <x-kpi label="Checklist Completion % (30d)" :value="$k['inspections']['completion_pct'] === null ? '—' : $k['inspections']['completion_pct'].'%'" :sub="$k['inspections']['done_30'].' of '.$k['inspections']['started_30'].' started inspections completed'" :tone="($k['inspections']['completion_pct'] ?? 100) < 80 ? 'amber' : 'emerald'" :href="route('inspections.index')" />
        <x-kpi label="TRIR (12 months)" :value="$s['trir'] ?? 'n/a'" :sub="$s['trir'] === null ? 'Add hours worked to calculate' : $s['recordables'].' recordables · per 200,000 h'" tone="amber" :href="$s['trir'] === null ? route('registry.index', 'work-hours') : route('reports.index')" />
        <x-kpi label="Open CAPA" :value="$c['open']" :sub="$c['overdue'].' overdue · on-time closure '.($c['on_time_pct'] === null ? 'n/a' : $c['on_time_pct'].'%')" :tone="$c['overdue'] ? 'red' : 'emerald'" :href="route('capas.index')" />
        <x-kpi label="Permits" :value="$k['permits']['active']" :sub="$k['permits']['pending'].' awaiting approval · '.$k['permits']['expired'].' expired open'" tone="sky" :href="route('permits.index')" />
    </div>
</section>

<div class="mt-5 grid gap-4 xl:grid-cols-5">
    <section class="panel xl:col-span-3">
        <div class="panel-head">
            <div><p class="panel-kicker">Trend</p><h2 class="panel-title mt-0.5">Incidents &amp; near-misses — 12 months</h2></div>
            <span class="stat-pill border-slate-200 bg-slate-50 text-slate-600">Rolling 12m</span>
        </div>
        <div class="p-4 md:p-5">
            <x-bars :labels="$k['trend']['labels']" :series="[['name' => 'All events', 'color' => '#0f172a', 'values' => $k['trend']['incidents']], ['name' => 'Near-misses', 'color' => '#f59e0b', 'values' => $k['trend']['near_miss']]]" />
            <div class="mt-4 flex flex-wrap gap-2 text-xs">
                <span class="stat-pill border-slate-200 bg-slate-50 text-slate-700">Near-miss : injury ratio <b class="ml-1 text-slate-900">{{ $s['near_miss'] }} : {{ $s['injuries'] }}</b></span>
                <span class="stat-pill border-emerald-200 bg-emerald-50 text-emerald-800">Observations (30d) <b class="ml-1">{{ $k['observations']['safe_30'] }}</b> positive</span>
                <span class="stat-pill border-amber-200 bg-amber-50 text-amber-800"><b class="mr-1">{{ $k['observations']['unsafe_30'] }}</b> unsafe</span>
            </div>
        </div>
    </section>

    <section class="panel xl:col-span-2" x-data="zoneRiskChart()" x-init="init()">
        <div class="panel-head">
            <div><p class="panel-kicker">Risk map</p><h2 class="panel-title mt-0.5">Zone risk — open actions &amp; audit score</h2></div>
        </div>
        <div class="p-4 md:p-5">
            @if (count($k['zones']))
                <div class="h-64"><canvas id="zoneRiskChart"></canvas></div>
                <ul class="mt-4 space-y-2">
                    @foreach ($k['zones'] as $z)
                        <li class="flex items-center justify-between gap-3 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
                            <span class="truncate font-semibold text-slate-800">{{ $z['zone'] }}</span>
                            <span class="flex items-center gap-2 shrink-0">{{ $z['open'] }} open @if ($z['score'] !== null)<span class="badge {{ $z['score'] >= 80 ? 'bg-emerald-500' : ($z['score'] >= 60 ? 'bg-amber-500' : 'bg-red-500') }} text-white">{{ $z['score'] }}</span>@endif</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-sm text-slate-500">No zone data yet.</p>
            @endif
        </div>
    </section>
</div>

<div class="mt-4 grid gap-4 xl:grid-cols-2">
    <section class="panel" x-data="{ busy: false, out: null, err: '', offline: false }">
        <div class="panel-head">
            <div><p class="panel-kicker">AI intelligence</p><h2 class="panel-title mt-0.5">Insights &amp; recommended actions</h2></div>
            @allows('ai', 'ai')<button class="btn btn-dark btn-sm" :disabled="busy" @click="busy = true; err = ''; out = null;
                fetch('{{ route('ai.run', 'insights') }}', {method: 'POST', headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content}, body: '{}'})
                .then(r => r.json().then(j => ({ok: r.ok, j}))).then(({ok, j}) => { if (!ok) { err = j.error || 'Failed'; return; } out = j.data; offline = j.offline; }).catch(() => err = 'Request failed').finally(() => busy = false)"><span x-show="!busy">✨ AI briefing</span><span x-show="busy" x-cloak>Analysing…</span></button>@endallows
        </div>
        <div class="p-4 md:p-5">
            <p class="text-sm text-red-600" x-show="err" x-text="err"></p>
            <div x-show="out" x-cloak class="mb-4 rounded-xl border border-violet-200 bg-gradient-to-br from-violet-50 to-white p-4 text-sm">
                <p class="font-semibold text-violet-950" x-text="out && out.headline"></p>
                <ol class="mt-2 list-decimal space-y-1 pl-5 text-slate-700"><template x-for="p in (out ? out.priorities : [])"><li x-text="p"></li></template></ol>
                <p class="mt-2 text-xs text-slate-500" x-show="offline">Offline briefing (no AI key).</p>
            </div>
            <ul class="space-y-3">
                @foreach ($insights as $i)
                    <li class="flex gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3 text-sm">
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ ['risk' => 'bg-red-100 text-red-700', 'warn' => 'bg-amber-100 text-amber-700', 'ok' => 'bg-emerald-100 text-emerald-700'][$i['tone']] }}">{{ ['risk'=>'!','warn'=>'◆','ok'=>'✓'][$i['tone']] }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-slate-900">{{ $i['title'] }}</p>
                            <p class="mt-0.5 text-slate-600">{{ $i['detail'] }}</p>
                            <p class="mt-2 text-xs text-slate-500">↳ {{ $i['action'] }} @if ($i['url'])<a href="{{ $i['url'] }}" class="font-semibold text-amber-700 hover:underline">Open</a>@endif</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    <section class="panel">
        <div class="panel-head">
            <div><p class="panel-kicker">Priority queue</p><h2 class="panel-title mt-0.5">Urgent actions (critical / high)</h2></div>
            <a href="{{ route('capas.index') }}" class="text-sm font-semibold text-amber-700 hover:underline">All →</a>
        </div>
        <div class="p-4 md:p-5">
            <ul class="space-y-2">
                @forelse ($c['urgent'] as $x)
                    <li>
                        <a href="{{ route('capas.show', $x) }}" class="group flex items-center gap-3 rounded-xl border border-slate-200 p-3 text-sm transition hover:border-amber-200 hover:bg-amber-50/50">
                            <x-badge :v="$x->severity" />
                            <span class="min-w-0 flex-1">
                                <b class="block truncate text-slate-900">{{ $x->title }}</b>
                                <span class="text-xs text-slate-500">{{ $x->reference }} · {{ $x->zone?->name }} · {{ $x->assignee?->name ?? 'unassigned' }}</span>
                            </span>
                            <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-bold {{ $x->isOverdue() ? 'bg-red-50 text-red-600' : 'bg-slate-100 text-slate-600' }}">{{ $x->isOverdue() ? 'Overdue' : $x->due_date->format('d M') }}</span>
                        </a>
                    </li>
                @empty
                    <li class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-8 text-center text-sm text-emerald-800">
                        <p class="font-semibold">No open critical or high actions.</p>
                        <p class="mt-1 text-emerald-700">The priority queue is clear.</p>
                    </li>
                @endforelse
            </ul>
        </div>
    </section>

    <section class="panel">
        <div class="panel-head">
            <div><p class="panel-kicker">Live feed</p><h2 class="panel-title mt-0.5">Recent incidents</h2></div>
            <a href="{{ route('incidents.index') }}" class="text-sm font-semibold text-amber-700 hover:underline">All →</a>
        </div>
        <div class="p-4 md:p-5">
            <ul class="divide-y divide-slate-100">
                @forelse ($recentIncidents as $i)
                    <li>
                        <a href="{{ route('incidents.show', $i) }}" class="flex items-center gap-3 py-3 text-sm transition hover:bg-slate-50 -mx-2 px-2 rounded-lg">
                            <x-badge :v="$i->type" />
                            <span class="min-w-0 flex-1 truncate font-medium text-slate-800">{{ $i->title }}</span>
                            <span class="shrink-0 text-xs text-slate-500">{{ $i->occurred_at->format('d M') }}</span>
                        </a>
                    </li>
                @empty
                    <li class="py-6 text-center text-sm text-slate-500">No incidents.</li>
                @endforelse
            </ul>
        </div>
    </section>

    <section class="panel">
        <div class="panel-head">
            <div><p class="panel-kicker">Readiness</p><h2 class="panel-title mt-0.5">Compliance &amp; readiness</h2></div>
        </div>
        <div class="p-4 md:p-5">
            <div class="grid grid-cols-2 gap-3 text-sm">
                <a href="{{ route('registry.index', 'compliance') }}" class="group rounded-xl border border-slate-200 p-4 transition hover:border-amber-200 hover:bg-amber-50/40">
                    <p class="text-3xl font-black tracking-tight {{ $k['compliance']['expired'] ? 'text-red-600' : 'text-slate-900' }}">{{ $k['compliance']['expired'] }}</p>
                    <p class="mt-1 font-medium text-slate-700">Licences expired</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $k['compliance']['soon'] }} due soon</p>
                </a>
                <a href="{{ route('registry.index', 'equipment') }}" class="group rounded-xl border border-slate-200 p-4 transition hover:border-amber-200 hover:bg-amber-50/40">
                    <p class="text-3xl font-black tracking-tight {{ $k['equipment']['overdue'] ? 'text-red-600' : 'text-slate-900' }}">{{ $k['equipment']['overdue'] }}</p>
                    <p class="mt-1 font-medium text-slate-700">Equipment overdue</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $k['equipment']['soon'] }} due soon</p>
                </a>
                <a href="{{ route('registry.index', 'chemicals') }}" class="group rounded-xl border border-slate-200 p-4 transition hover:border-amber-200 hover:bg-amber-50/40">
                    <p class="text-3xl font-black tracking-tight {{ count($k['chemicals']['conflicts']) ? 'text-red-600' : 'text-slate-900' }}">{{ count($k['chemicals']['conflicts']) }}</p>
                    <p class="mt-1 font-medium text-slate-700">Chemical conflicts</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $k['chemicals']['sds_due'] }} SDS due</p>
                </a>
                <a href="{{ route('registry.index', 'drills') }}" class="group rounded-xl border border-slate-200 p-4 transition hover:border-amber-200 hover:bg-amber-50/40">
                    <p class="text-3xl font-black tracking-tight {{ $k['drills']['overdue'] ? 'text-amber-600' : 'text-emerald-600' }}">{{ $k['drills']['days'] ?? '—' }}</p>
                    <p class="mt-1 font-medium text-slate-700">Days since last drill</p>
                    <p class="mt-1 text-xs text-slate-500">Emergency readiness</p>
                </a>
            </div>
            @if ($livePermits->count())
                <div class="mt-4 border-t border-slate-100 pt-4">
                    <p class="panel-kicker mb-2">Live permits</p>
                    <div class="space-y-2">
                        @foreach ($livePermits as $p)
                            <a href="{{ route('permits.show', $p) }}" class="flex items-center justify-between gap-3 rounded-lg px-2 py-2 text-sm hover:bg-slate-50">
                                <span class="min-w-0 truncate text-slate-700"><span class="font-semibold text-slate-900">{{ $p->reference }}</span> · {{ $p->typeLabel() }} · {{ $p->zone?->name }}</span>
                                <x-badge :v="$p->status" />
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>
</div>

<section class="panel mt-4">
    <div class="panel-head">
        <div><p class="panel-kicker">Vision AI</p><h2 class="panel-title mt-0.5">Recent AI audit feed</h2></div>
        <a href="{{ route('ai.photo.index') }}" class="text-sm font-semibold text-amber-700 hover:underline">All →</a>
    </div>
    <div class="p-4 md:p-5">
        <ul class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @forelse ($recentAi as $ai)
                <li>
                    <a href="{{ route('ai.photo.show', $ai) }}" class="group flex gap-3 rounded-xl border border-slate-200 p-3 transition hover:border-amber-200 hover:bg-amber-50/30">
                        <img src="{{ route('ai.photo.image', $ai) }}" alt="" class="h-20 w-20 rounded-lg object-cover ring-1 ring-slate-200" loading="lazy">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $ai->zone?->name ?? 'General area' }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $ai->inspection_type }}</p>
                            <div class="mt-2 flex items-center gap-2">
                                <span class="text-lg font-black {{ \App\Support\Ui::score($ai->overall_score) }}">{{ $ai->overall_score }}</span>
                                <x-badge :v="$ai->risk_level" />
                            </div>
                            <p class="mt-1 text-[11px] text-slate-400">{{ $ai->created_at->format('d M H:i') }}</p>
                        </div>
                    </a>
                </li>
            @empty
                <li class="sm:col-span-2 xl:col-span-4 rounded-xl border border-dashed border-slate-300 px-4 py-10 text-center text-sm text-slate-500">No AI inspections yet. <a href="{{ route('ai.photo.index') }}" class="font-semibold text-amber-700 hover:underline">Run one</a>.</li>
            @endforelse
        </ul>
    </div>
</section>

@push('scripts')
<script src="{{ asset('js/chart.umd.min.js') }}"></script>
<script>
function zoneRiskChart() {
    return {
        chart: null,
        init() {
            if (this.chart) {
                try { this.chart.destroy(); } catch (e) {}
                this.chart = null;
            }
            const zones = @json($k['zones']);
            const ctx = document.getElementById('zoneRiskChart');
            if (!ctx || !zones.length || typeof Chart === 'undefined') return;
            this.chart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: zones.map(z => z.zone),
                    datasets: [
                        { label: 'Critical', data: zones.map(z => z.critical || 0), backgroundColor: '#EF4444', stack: 'open', borderRadius: 4 },
                        { label: 'High', data: zones.map(z => z.high || 0), backgroundColor: '#F97316', stack: 'open', borderRadius: 4 },
                        { label: 'Medium', data: zones.map(z => z.medium || 0), backgroundColor: '#FBBF24', stack: 'open', borderRadius: 4 },
                        { label: 'Low', data: zones.map(z => z.low || 0), backgroundColor: '#10B981', stack: 'open', borderRadius: 4 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: 'y',
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true } } },
                    scales: {
                        x: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef2f7' } },
                        y: { stacked: true, grid: { display: false } }
                    }
                }
            });
        }
    }
}
</script>
@endpush
@endsection

