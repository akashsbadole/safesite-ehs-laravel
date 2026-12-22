@extends('layouts.app')
@section('title', 'Checklist templates')
@section('content')
<x-page-header title="Checklist Templates" subtitle="Build inspection, audit and pre-use checklists once; run them anywhere.">
    @allows('create', 'templates')<a href="{{ route('templates.create') }}" class="btn btn-primary">＋ New template</a>@endallows
</x-page-header>
<div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
@forelse ($items as $t)
    <div class="card flex flex-col p-4"><div class="flex items-start justify-between gap-2"><h2 class="font-bold">{{ $t->name }}</h2><x-badge tone="info">{{ ucfirst(str_replace('_', ' ', $t->type)) }}</x-badge></div>
        <p class="mt-1 flex-1 text-sm text-slate-600">{{ $t->description }}</p><p class="mt-2 text-xs text-slate-500">{{ $t->items_count }} items @if (! $t->is_active)· inactive @endif</p>
        <div class="mt-3 flex flex-wrap gap-2">
            @allows('create', 'inspections')<form method="POST" action="{{ route('inspections.start') }}">@csrf<input type="hidden" name="template_id" value="{{ $t->id }}"><button class="btn btn-primary btn-sm">▶ Run</button></form>@endallows
            @allows('update', 'templates')<a href="{{ route('templates.edit', $t) }}" class="btn btn-light btn-sm">Edit</a>@endallows
            @allows('delete', 'templates')<form method="POST" action="{{ route('templates.destroy', $t) }}" onsubmit="return confirm('Delete template?')">@csrf @method('DELETE')<button class="btn btn-light btn-sm">Delete</button></form>@endallows
        </div></div>
@empty<p class="card p-8 text-center text-slate-500 sm:col-span-3">No templates yet.</p>@endforelse
</div>
@endsection
