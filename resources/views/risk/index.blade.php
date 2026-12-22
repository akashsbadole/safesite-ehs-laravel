@extends('layouts.app')
@section('title', 'Risk Assessments')
@section('content')
<x-page-header title="Risk Assessments & JSA" subtitle="5×5 risk matrix, hierarchy of controls, approvals and review dates — with AI-drafted assessments.">
    @allows('ai', 'ai')<a href="{{ route('ai.tools') }}" class="btn btn-dark">✨ AI generate</a>@endallows
    @allows('create', 'risk')<a href="{{ route('risk.create') }}" class="btn btn-primary">＋ New assessment</a>@endallows
</x-page-header>
<div class="grid gap-4 lg:grid-cols-4">
    <div class="card p-4 text-center"><h2 class="mb-2 font-bold">Residual risk heat-map</h2><x-matrix :counts="$grid" /><p class="mt-2 text-xs text-slate-500">Number of steps at each residual rating.</p></div>
    <div class="card overflow-x-auto lg:col-span-3"><table class="w-full min-w-[620px]">
        <thead class="bg-slate-50"><tr><th class="th">Ref</th><th class="th">Task</th><th class="th">Zone</th><th class="th">Inherent → residual</th><th class="th">Review</th><th class="th">Status</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse ($items as $ra)
            <tr class="hover:bg-amber-50/40"><td class="td"><a class="font-semibold text-amber-700 hover:underline" href="{{ route('risk.show', $ra) }}">{{ $ra->reference }}</a></td><td class="td">{{ \Illuminate\Support\Str::limit($ra->title, 50) }}@if ($ra->source !== 'manual')<span class="badge ml-1 bg-violet-100 text-violet-800">AI</span>@endif</td><td class="td">{{ $ra->zone?->name ?? '—' }}</td>
                <td class="td"><span class="badge {{ \App\Support\Ui::riskTone($ra->topInherent()) }}">{{ $ra->topInherent() }}</span> → <span class="badge {{ \App\Support\Ui::riskTone($ra->topResidual()) }}">{{ $ra->topResidual() }} {{ \App\Support\Ui::riskLabel($ra->topResidual()) }}</span></td>
                <td class="td">@include('partials.expiry', ['date' => $ra->review_date, 'soon' => 30])</td><td class="td"><x-badge :v="$ra->status" /></td></tr>
        @empty<tr><td colspan="6" class="td py-10 text-center text-slate-500">No risk assessments yet.</td></tr>@endforelse
        </tbody></table></div>
</div>
@endsection
