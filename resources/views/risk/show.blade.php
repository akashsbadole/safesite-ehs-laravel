@extends('layouts.app')
@section('title', $ra->reference)
@section('content')
@php $pts = $ra->steps->values()->map(fn ($s, $i) => ['n' => $i + 1, 'l' => $s->residual_likelihood, 's' => $s->residual_severity])->all(); @endphp
<x-page-header :title="$ra->reference.' — '.$ra->title" :subtitle="($ra->zone?->name ?? 'No zone').' · assessed by '.($ra->assessor?->name ?? '—').' · review '.$ra->review_date->format('d M Y')">
    <a href="{{ route('risk.index') }}" class="btn btn-light">← Back</a><button onclick="window.print()" class="btn btn-light">🖨 Print</button>
    @allows('update', 'risk')<a href="{{ route('risk.edit', $ra) }}" class="btn btn-dark">Edit</a>@endallows
    @if ($ra->status === 'draft')@allows('approve', 'risk')<form method="POST" action="{{ route('risk.approve', $ra) }}">@csrf<button class="btn btn-success">✓ Approve</button></form>@endallows @endif
    @allows('delete', 'risk')<form method="POST" action="{{ route('risk.destroy', $ra) }}" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="btn btn-danger">Delete</button></form>@endallows
</x-page-header>
<div class="grid gap-4 lg:grid-cols-4">
    <div class="space-y-4 lg:col-span-3">
        <div class="card flex flex-wrap items-center gap-2 p-4 text-sm"><x-badge :v="$ra->status" />@if ($ra->approver ?? false) @endif @if ($ra->source !== 'manual')<span class="badge bg-violet-100 text-violet-800">{{ $ra->source === 'ai' ? 'AI-drafted' : 'Template-drafted' }}</span>@endif
            @foreach ($ra->permits_required ?? [] as $p)<span class="badge bg-red-100 text-red-700">🔑 {{ $p }}</span>@endforeach @foreach ($ra->ppe ?? [] as $p)<span class="badge bg-amber-100 text-amber-800">⛑ {{ $p }}</span>@endforeach
            @if ($ra->task_description)<p class="w-full text-slate-600">{{ $ra->task_description }}</p>@endif</div>
        @foreach ($ra->steps as $i => $s)
            <article class="card p-4"><div class="flex flex-wrap items-center justify-between gap-2"><h3 class="font-bold"><span class="mr-2 inline-flex h-6 w-6 items-center justify-center rounded-full bg-slate-900 text-xs text-white">{{ $i + 1 }}</span>{{ $s->step }}</h3>
                <div class="flex items-center gap-1 text-xs"><span class="badge {{ \App\Support\Ui::riskTone($s->inherent()) }}">Inherent {{ $s->inherent() }}</span>→<span class="badge {{ \App\Support\Ui::riskTone($s->residual()) }}">Residual {{ $s->residual() }} · {{ \App\Support\Ui::riskLabel($s->residual()) }}</span></div></div>
                <p class="mt-2 text-sm"><b>Hazard:</b> {{ $s->hazard }} @if ($s->consequence)<span class="text-slate-600">→ {{ $s->consequence }}</span>@endif</p>
                @if ($s->controls)<ul class="mt-2 space-y-1 text-sm">@foreach ($s->controls as $c)<li><span class="badge mr-1 bg-slate-100 text-slate-700">{{ $c['level'] }}</span>{{ $c['text'] }}</li>@endforeach</ul>@endif</article>
        @endforeach
        @if ($ra->emergency_notes)<div class="card p-4 text-sm"><b>Emergency arrangements:</b> {{ $ra->emergency_notes }}</div>@endif
    </div>
    <div class="space-y-4"><div class="card p-4 text-center"><h2 class="mb-2 font-bold">Residual matrix</h2><x-matrix :points="$pts" /></div>
        <div class="no-print space-y-4">@include('partials.attachments', ['model' => $ra, 'module' => 'risk']) @include('partials.audit', ['model' => $ra])</div></div>
</div>
@endsection
