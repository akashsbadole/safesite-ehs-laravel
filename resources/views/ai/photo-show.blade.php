@extends('layouts.app')
@section('title', 'AI Inspection')
@section('content')
<x-page-header :title="($ai->zone?->name ?? 'General area').' — '.$ai->inspection_type" :subtitle="$ai->created_at->format('d M Y H:i').' · '.($ai->user?->name ?? '—').' · '.($ai->source === 'ai' ? 'AI ('.$ai->model.')' : 'Demo sample')">
    <a href="{{ route('ai.photo.index') }}" class="btn btn-light">← Back</a>
    @if (count($ai->hazards ?? []) > count($ai->capa_map ?? []))@allows('create', 'capas')<form method="POST" action="{{ route('ai.photo.capa', $ai) }}">@csrf<input type="hidden" name="all" value="1"><button class="btn btn-dark">Create CAPA for all hazards</button></form>@endallows @endif
    <button onclick="window.print()" class="btn btn-light">🖨 Print</button>
</x-page-header>
<div class="grid gap-4 lg:grid-cols-5">
    <div class="lg:col-span-2"><div class="card overflow-hidden lg:sticky lg:top-20"><img src="{{ route('ai.photo.image', $ai) }}" alt="Inspection photo" class="w-full bg-slate-900 object-contain"></div></div>
    <div class="space-y-4 lg:col-span-3">
        <div class="card flex items-center gap-5 p-4">
            <div class="text-center"><p class="text-5xl font-extrabold {{ \App\Support\Ui::score($ai->overall_score) }}">{{ $ai->overall_score }}</p><p class="text-xs font-semibold uppercase text-slate-500">/ 100</p></div>
            <div><p class="text-xs font-semibold uppercase text-slate-500">Risk level <x-badge :v="$ai->risk_level" class="ml-1" /></p><p class="mt-1 text-sm text-slate-700">{{ $ai->summary }}</p></div>
        </div>
        <h2 class="text-lg font-bold">Detected hazards ({{ count($ai->hazards ?? []) }})</h2>
        @forelse ($ai->hazards ?? [] as $i => $h)
            <article class="card border-l-4 p-4 {{ ['critical' => 'border-l-red-500', 'high' => 'border-l-orange-500', 'medium' => 'border-l-amber-400', 'low' => 'border-l-emerald-500'][$h['severity']] ?? '' }}">
                <div class="flex flex-wrap items-start justify-between gap-2"><h3 class="font-bold">{{ $h['title'] }}</h3><div class="flex gap-1.5"><x-badge :v="$h['severity']" /><x-badge tone="info">{{ $h['category'] }}</x-badge></div></div>
                <p class="mt-2 text-sm text-slate-700">{{ $h['description'] }}</p>
                <p class="mt-2 text-xs text-slate-600">⚖ {{ $h['standard'] }}</p>
                @if (! empty($h['actions']))<p class="mt-3 text-xs font-bold uppercase text-slate-500">Immediate action</p><ol class="list-decimal pl-5 text-sm">@foreach ($h['actions'] as $a)<li>{{ $a }}</li>@endforeach</ol>@endif
                @if (! empty($h['ppe']))<p class="mt-3 flex flex-wrap items-center gap-1.5 text-xs"><b class="uppercase text-slate-500">PPE</b>@foreach ($h['ppe'] as $p)<span class="badge bg-amber-100 text-amber-800">⛑ {{ $p }}</span>@endforeach</p>@endif
                <div class="no-print mt-3">
                    @if (isset($ai->capa_map[$i]))<a href="{{ route('capas.show', $ai->capa_map[$i]['id']) }}" class="btn btn-light btn-sm">✓ {{ $ai->capa_map[$i]['ref'] }} created — open</a>
                    @else @allows('create', 'capas')<form method="POST" action="{{ route('ai.photo.capa', $ai) }}">@csrf<input type="hidden" name="index[]" value="{{ $i }}"><button class="btn btn-primary btn-sm">Create CAPA ticket</button></form>@endallows @endif
                </div>
            </article>
        @empty
            <p class="card p-4 text-sm text-slate-600">No hazards were identified in this photo.</p>
        @endforelse
        @if (! empty($ai->positives))<div class="card border-l-4 border-l-emerald-500 p-4"><h3 class="font-bold text-emerald-800">✓ Positive observations</h3><ul class="mt-2 list-disc pl-5 text-sm">@foreach ($ai->positives as $p)<li>{{ $p }}</li>@endforeach</ul></div>@endif
    </div>
</div>
@endsection
