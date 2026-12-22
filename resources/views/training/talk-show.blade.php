@extends('layouts.app')
@section('title', $t->topic)
@section('content')
<x-page-header :title="$t->topic" :subtitle="$t->held_at->format('d M Y H:i').' · '.$t->duration_min.' min · '.($t->conductor?->name ?? '—').' · '.($t->zone?->name ?? 'All zones')">
    <a href="{{ route('talks.index') }}" class="btn btn-light">← Back</a><button onclick="window.print()" class="btn btn-light">🖨 Print sign-in sheet</button>
    @allows('update', 'talks')<a href="{{ route('talks.edit', $t) }}" class="btn btn-dark">Edit</a>@endallows
    @allows('delete', 'talks')<form method="POST" action="{{ route('talks.destroy', $t) }}" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="btn btn-danger">Delete</button></form>@endallows
</x-page-header>
<div class="grid gap-4 lg:grid-cols-3">
    <div class="space-y-4 lg:col-span-2">
        <div class="card p-5"><h2 class="mb-2 font-bold">Key points</h2><ul class="list-disc space-y-1 pl-5 text-sm">@foreach ($t->key_points ?? [] as $p)<li>{{ $p }}</li>@endforeach</ul>
            @if ($t->discussion)<h2 class="mb-2 mt-4 font-bold">Discussion</h2><ul class="list-disc space-y-1 pl-5 text-sm">@foreach ($t->discussion as $p)<li>{{ $p }}</li>@endforeach</ul>@endif
            @if ($t->notes)<p class="mt-4 text-sm"><b>Notes:</b> {{ $t->notes }}</p>@endif</div>
        @if ($t->quiz)<div class="card p-5"><h2 class="mb-2 font-bold">Quiz</h2>@foreach ($t->quiz as $n => $q)<div class="mb-3 text-sm"><p class="font-semibold">{{ $n + 1 }}. {{ $q['q'] }}</p><ul class="mt-1 space-y-0.5">@foreach ($q['options'] as $k => $o)<li>{{ $k === ($q['answer_index'] ?? -1) ? '✅' : '◻️' }} {{ $o }}</li>@endforeach</ul></div>@endforeach</div>@endif
    </div>
    <div class="card h-fit p-5"><h2 class="mb-2 font-bold">Attendance ({{ $t->attendees->count() }})</h2>
        @forelse ($t->attendees as $a)<p class="flex justify-between border-b border-slate-100 py-1.5 text-sm"><span>{{ $a->name }}</span><span class="text-slate-400">______________</span></p>@empty<p class="text-sm text-slate-500">No attendees recorded.</p>@endforelse</div>
</div>
@endsection
