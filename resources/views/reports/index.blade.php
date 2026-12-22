@extends('layouts.app')
@section('title', 'Reports')
@section('content')
@php $s = $k['safety']; @endphp
<x-page-header title="Safety Performance Report" subtitle="{{ $from->format('d M Y') }} — {{ $to->format('d M Y') }}">
    <a href="{{ route('reports.shift-audit', ['date' => now()->toDateString()]) }}" class="btn btn-dark">🗓 Shift Safety Audit</a>
    <button onclick="window.print()" class="btn btn-primary">🖨 Print / Save as PDF</button>
    @allows('export', 'incidents')<a href="{{ route('incidents.index', ['export' => 'csv']) }}" class="btn btn-light btn-sm">⇩ Incidents</a>@endallows
    @allows('export', 'capas')<a href="{{ route('capas.index', ['export' => 'csv']) }}" class="btn btn-light btn-sm">⇩ CAPA</a>@endallows
    @allows('export', 'training')<a href="{{ route('training.index', ['export' => 'csv']) }}" class="btn btn-light btn-sm">⇩ Training</a>@endallows
</x-page-header>
<form method="GET" class="card no-print mb-4 flex flex-wrap items-end gap-2 p-3">
    <div><label class="label">From</label><input type="date" name="from" value="{{ $from->toDateString() }}" class="input"></div><div><label class="label">To</label><input type="date" name="to" value="{{ $to->toDateString() }}" class="input"></div><button class="btn btn-dark btn-sm">Apply</button>
</form>
<article class="card space-y-6 p-6">
    <header class="border-b-4 border-slate-900 pb-3"><p class="text-xs font-bold uppercase tracking-widest text-amber-600">EHS performance report</p><h2 class="text-2xl font-extrabold">{{ $orgName }}</h2><p class="text-sm text-slate-600">Period {{ $from->format('d M Y') }} – {{ $to->format('d M Y') }} · generated {{ now()->format('d M Y H:i') }} by {{ auth()->user()->name }}</p></header>
    <section><h3 class="mb-2 border-b-2 border-amber-500 pb-1 font-bold uppercase tracking-wide">Lagging indicators (rolling 12 months)</h3>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">@foreach ([['TRIR', $s['trir'], 'recordables × 200,000 ÷ hours'], ['LTIFR', $s['ltifr'], 'LTIs × 1,000,000 ÷ hours'], ['Severity rate', $s['severity_rate'], 'lost days × 200,000 ÷ hours'], ['Days since LTI', $s['days_since_lti'], 'from last lost-time injury']] as [$l, $v, $note])<div class="rounded-lg border border-slate-200 p-3"><p class="text-[11px] font-semibold uppercase text-slate-500">{{ $l }}</p><p class="text-2xl font-extrabold">{{ $v ?? 'n/a' }}</p><p class="text-[10px] text-slate-500">{{ $note }}</p></div>@endforeach</div>
        <p class="mt-2 text-xs text-slate-500">Hours worked (12 months): {{ number_format($s['hours']) }} · recordable incidents: {{ $s['recordables'] }} · lost days: {{ $s['lost_days'] }}</p></section>
    <section><h3 class="mb-2 border-b-2 border-amber-500 pb-1 font-bold uppercase tracking-wide">Period activity</h3>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-5 text-center">@foreach ([['Incidents', $incidents->count()], ['Actions opened', $capaOpened], ['Actions closed', $capaClosed], ['Inspections', $inspections->count()], ['Observations', $observations->count()]] as [$l, $v])<div class="rounded-lg border border-slate-200 p-3"><p class="text-2xl font-extrabold">{{ $v }}</p><p class="text-xs text-slate-500">{{ $l }}</p></div>@endforeach</div>
        <div class="mt-3 grid gap-4 sm:grid-cols-2 text-sm"><div><p class="label">Incidents by type</p>@forelse ($byType as $t => $n)<p class="flex justify-between border-b border-slate-100 py-1"><span>{{ config('ehs.incident_types.'.$t, $t) }}</span><b>{{ $n }}</b></p>@empty<p class="text-slate-500">None.</p>@endforelse</div>
            <div><p class="label">Incidents by severity</p>@forelse ($bySeverity as $t => $n)<p class="flex justify-between border-b border-slate-100 py-1"><span>{{ ucfirst($t) }}</span><b>{{ $n }}</b></p>@empty<p class="text-slate-500">None.</p>@endforelse</div></div></section>
    <section><h3 class="mb-2 border-b-2 border-amber-500 pb-1 font-bold uppercase tracking-wide">Incident log</h3>
        @forelse ($incidents as $i)<p class="break-inside-avoid border-b border-slate-100 py-1.5 text-sm"><b>{{ $i->reference }}</b> · {{ $i->occurred_at->format('d M H:i') }} · {{ $i->typeLabel() }} · {{ ucfirst($i->severity) }} · {{ $i->zone?->name ?? '—' }} — {{ $i->title }}@if ($i->root_cause)<span class="text-slate-500"> (root cause: {{ $i->root_cause }})</span>@endif</p>@empty<p class="text-sm text-slate-500">No incidents in this period.</p>@endforelse</section>
    <section><h3 class="mb-2 border-b-2 border-amber-500 pb-1 font-bold uppercase tracking-wide">Leading indicators &amp; readiness</h3>
        <div class="grid gap-2 text-sm sm:grid-cols-2">
            <p>CAPA: <b>{{ $k['capa']['open'] }}</b> open, <b>{{ $k['capa']['overdue'] }}</b> overdue, on-time closure <b>{{ $k['capa']['on_time_pct'] ?? 'n/a' }}{{ $k['capa']['on_time_pct'] !== null ? '%' : '' }}</b>, average closure <b>{{ $k['capa']['avg_close_days'] ?? 'n/a' }}</b> days</p>
            <p>Inspections (period): <b>{{ $inspections->count() }}</b>, average score <b>{{ $inspections->count() ? round($inspections->avg('score')).'%' : 'n/a' }}</b>; schedules overdue <b>{{ $k['inspections']['schedules_overdue'] }}</b></p>
            <p>Training compliance: <b>{{ $k['training']['pct'] ?? 'n/a' }}{{ $k['training']['pct'] !== null ? '%' : '' }}</b> ({{ $k['training']['gaps'] }} gaps)</p>
            <p>Permits issued in period: <b>{{ $permits->count() }}</b> · active now <b>{{ $k['permits']['active'] }}</b></p>
            <p>Statutory items: <b>{{ $k['compliance']['expired'] }}</b> expired, <b>{{ $k['compliance']['soon'] }}</b> due soon</p>
            <p>Equipment: <b>{{ $k['equipment']['overdue'] }}</b> overdue, <b>{{ $k['equipment']['soon'] }}</b> due soon · chemical conflicts <b>{{ count($k['chemicals']['conflicts']) }}</b></p>
        </div></section>
    <footer class="grid grid-cols-2 gap-10 pt-8 text-sm"><div class="border-t border-slate-900 pt-1">EHS Manager — signature &amp; date</div><div class="border-t border-slate-900 pt-1">Plant Manager — signature &amp; date</div></footer>
</article>
@endsection
