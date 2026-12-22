@extends('layouts.app')
@section('title', $c->reference)
@section('content')
<x-page-header :title="$c->reference.' — '.$c->title" :subtitle="($c->zone?->name ?? 'No zone').' · assigned to '.($c->assignee?->name ?? 'nobody').' · due '.$c->due_date->format('d M Y')">
    <a href="{{ route('capas.index') }}" class="btn btn-light">← Back</a>
    @allows('update', 'capas')<a href="{{ route('capas.edit', $c) }}" class="btn btn-dark">Edit</a>@endallows
    @allows('delete', 'capas')<form method="POST" action="{{ route('capas.destroy', $c) }}" onsubmit="return confirm('Delete this action?')">@csrf @method('DELETE')<button class="btn btn-danger">Delete</button></form>@endallows
</x-page-header>
@php $isOwner = $c->assigned_to === auth()->id(); $canWork = $isOwner || auth()->user()->allows('update', 'capas'); @endphp
<ol class="no-print mb-4 grid grid-cols-4 gap-1 text-center text-[11px] font-bold uppercase scroll-table">
    @foreach (config('ehs.capa_statuses') as $k => $label)@php $keys = array_keys(config('ehs.capa_statuses')); $cur = array_search($c->status, $keys); $idx = array_search($k, $keys); @endphp<li class="rounded-md px-1 py-2 {{ $idx < $cur ? 'bg-emerald-100 text-emerald-800' : ($idx === $cur ? 'bg-amber-500 text-slate-900' : 'bg-slate-200 text-slate-500') }}">{{ $label }}</li>@endforeach
</ol>
<div class="grid gap-4 lg:grid-cols-3">
<div class="space-y-4 lg:col-span-2">
    <div class="card space-y-3 p-5 text-sm">
        <div class="flex flex-wrap gap-2"><x-badge :v="$c->severity" /><x-badge :v="$c->status" />@if ($c->isOverdue())<x-badge tone="expired">Overdue</x-badge>@endif @if ($c->category)<x-badge tone="info">{{ $c->category }}</x-badge>@endif</div>
        @if ($c->description)<p class="whitespace-pre-line">{{ $c->description }}</p>@endif
        @if ($c->actions)<div><p class="label">Action steps</p><ol class="list-decimal pl-5">@foreach ($c->actions as $a)<li>{{ $a }}</li>@endforeach</ol></div>@endif
        @if ($c->source)<p class="text-xs text-slate-500">Source: {{ class_basename($c->source_type) }} {{ $c->source->reference ?? '#'.$c->source_id }}</p>@endif
        @if ($c->closure_notes)<div class="rounded-lg bg-slate-50 p-3"><p class="label">Completion notes</p><p class="whitespace-pre-line">{{ $c->closure_notes }}</p></div>@endif
        @if ($c->verified_at)<p class="text-xs text-emerald-700">✓ Verified by {{ $c->verifier?->name }} on {{ $c->verified_at->format('d M Y H:i') }}</p>@endif
    </div>
    <div class="card no-print space-y-3 p-5">
        <h2 class="font-bold">Workflow</h2>
        @if ($c->status === 'open' && $canWork)<form method="POST" action="{{ route('capas.transition', [$c, 'start']) }}">@csrf<button class="btn btn-dark">▶ Start work</button></form>@endif
        @if ($c->status === 'in_progress' && $canWork)
            <form method="POST" action="{{ route('capas.transition', [$c, 'submit']) }}" class="space-y-2">@csrf
                <x-field name="closure_notes" label="What was done? (proof photo/document must be uploaded first)" type="textarea" :rows="3" :value="$c->closure_notes" required />
                <button class="btn btn-primary">Submit for verification</button>
            </form>
        @endif
        @if ($c->status === 'pending_verification')
            @allows('approve', 'capas')
                <div class="flex flex-wrap gap-2"><form method="POST" action="{{ route('capas.transition', [$c, 'close']) }}">@csrf<button class="btn btn-success">✓ Verify &amp; close</button></form><form method="POST" action="{{ route('capas.transition', [$c, 'reject']) }}">@csrf<button class="btn btn-light">Send back</button></form></div>
                <p class="text-xs text-slate-500">Segregation of duties applies: the assignee cannot verify their own action.</p>
            @else<p class="text-sm text-slate-600">Waiting for a manager or supervisor to verify.</p>@endallows
        @endif
        @if ($c->status === 'closed')@allows('update', 'capas')<form method="POST" action="{{ route('capas.transition', [$c, 'reopen']) }}">@csrf<button class="btn btn-light">Reopen</button></form>@endallows @endif
    </div>
</div>
<div class="space-y-4">@include('partials.attachments', ['model' => $c, 'module' => 'capas']) @include('partials.comments', ['model' => $c]) @include('partials.audit', ['model' => $c])</div>
</div>
@endsection
