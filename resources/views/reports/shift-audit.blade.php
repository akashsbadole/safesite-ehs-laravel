@extends('layouts.app')
@section('title', 'Shift Safety Audit Report')
@section('content')
@php $s = $k['safety']; $c = $k['capa']; @endphp
<x-page-header title="Shift Safety Audit Report" subtitle="{{ $date->format('l, d F Y') }} — printable shift audit snapshot">
    <a href="{{ route('reports.index') }}" class="btn btn-light">← Reports</a>
    <a href="{{ route('reports.shift-audit', ['date' => $date->toDateString(), 'download' => 1]) }}" class="btn btn-dark">⬇ Download</a>
    <button onclick="window.print()" class="btn btn-primary">🖨 Print / Save as PDF</button>
</x-page-header>

<article class="card space-y-6 p-6">
    <header class="border-b-4 border-slate-900 pb-3">
        <p class="text-xs font-bold uppercase tracking-widest text-amber-600">SafeSite EHS — Shift Safety Audit</p>
        <h2 class="text-2xl font-extrabold">{{ $orgName }}</h2>
        <p class="text-sm text-slate-600">Audit date: {{ $date->format('d M Y') }} · Generated {{ now()->format('d M Y H:i') }} by {{ auth()->user()->name }}</p>
    </header>

    <section>
        <h3 class="mb-2 border-b-2 border-amber-500 pb-1 font-bold uppercase tracking-wide">KPI snapshot</h3>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ([['Days without LTI', $s['days_since_lti'] ?? '—'], ['Safe Man-Hours (12m)', number_format($s['hours'])], ['Avg Site Safety Score (30d)', ($k['inspections']['avg_score'] ?? '—').($k['inspections']['avg_score'] !== null ? '%' : '')], ['Open Critical Hazards', $c['critical_open']], ['Checklist Completion % (30d)', ($k['inspections']['completion_pct'] ?? '—').($k['inspections']['completion_pct'] !== null ? '%' : '')], ['Open CAPA', $c['open']], ['Overdue CAPA', $c['overdue']], ['Active Permits', $k['permits']['active']]] as [$l,$v])
                <div class="rounded-lg border border-slate-200 p-3"><p class="text-[11px] font-semibold uppercase text-slate-500">{{ $l }}</p><p class="text-2xl font-extrabold">{{ $v }}</p></div>
            @endforeach
        </div>
    </section>

    <section>
        <h3 class="mb-2 border-b-2 border-amber-500 pb-1 font-bold uppercase tracking-wide">Incidents (selected day)</h3>
        @forelse ($incidents as $i)
            <p class="break-inside-avoid border-b border-slate-100 py-1.5 text-sm"><b>{{ $i->reference }}</b> · {{ $i->occurred_at->format('H:i') }} · {{ $i->typeLabel() }} · {{ ucfirst($i->severity) }} · {{ $i->zone?->name ?? '—' }} — {{ $i->title }}</p>
        @empty
            <p class="text-sm text-slate-500">No incidents recorded on this date.</p>
        @endforelse
    </section>

    <section>
        <h3 class="mb-2 border-b-2 border-amber-500 pb-1 font-bold uppercase tracking-wide">Permits active on date</h3>
        @forelse ($permits as $p)
            <p class="break-inside-avoid border-b border-slate-100 py-1.5 text-sm"><b>{{ $p->reference }}</b> · {{ $p->typeLabel() }} · {{ $p->zone?->name ?? '—' }} · {{ ucfirst($p->status) }} · {{ $p->title }}</p>
        @empty
            <p class="text-sm text-slate-500">No permits active on this date.</p>
        @endforelse
    </section>

    <section>
        <h3 class="mb-2 border-b-2 border-amber-500 pb-1 font-bold uppercase tracking-wide">Inspections (selected day)</h3>
        @forelse ($inspections as $i)
            <p class="break-inside-avoid border-b border-slate-100 py-1.5 text-sm"><b>#{{ $i->id }}</b> · {{ $i->template?->name }} · {{ $i->zone?->name ?? '—' }} · {{ ucfirst($i->status) }} @if($i->score !== null) · Score {{ $i->score }}% @endif · {{ $i->inspector?->name ?? '—' }}</p>
        @empty
            <p class="text-sm text-slate-500">No inspections recorded on this date.</p>
        @endforelse
    </section>

    <section>
        <h3 class="mb-2 border-b-2 border-amber-500 pb-1 font-bold uppercase tracking-wide">Open critical/high CAPA</h3>
        @forelse ($capas as $capa)
            <p class="break-inside-avoid border-b border-slate-100 py-1.5 text-sm"><b>{{ $capa->reference }}</b> · {{ ucfirst($capa->severity) }} · {{ ucfirst(str_replace('_',' ',$capa->status)) }} · {{ $capa->zone?->name ?? '—' }} — {{ $capa->title }} @if($capa->due_date) (due {{ $capa->due_date->format('d M Y') }}) @endif</p>
        @empty
            <p class="text-sm text-emerald-700">No open critical/high CAPA.</p>
        @endforelse
    </section>

    <footer class="grid grid-cols-2 gap-10 pt-8 text-sm">
        <div class="border-t border-slate-900 pt-1">Shift Supervisor — signature &amp; date</div>
        <div class="border-t border-slate-900 pt-1">EHS Manager — signature &amp; date</div>
    </footer>
</article>
@endsection
