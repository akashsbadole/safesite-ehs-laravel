@extends('layouts.app')
@section('title', 'AI Photo Inspection')
@section('content')
<x-page-header title="AI Photo Safety Inspection" subtitle="Upload or capture a site photo — the vision model detects hazards, scores risk and cites standards.">
    <span class="badge {{ $aiOn ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $aiOn ? 'AI connected' : 'No AI key — demo mode' }}</span>
</x-page-header>
@allows('create', 'ai')
<form method="POST" action="{{ route('ai.photo.store') }}" enctype="multipart/form-data" class="card mb-6 grid gap-4 p-5 md:grid-cols-3" x-data="{ prev: null }">
    @csrf
    <x-field name="zone_id" label="Plant zone / area" type="select" :options="$zones" />
    <x-field name="inspection_type" label="Inspection type" type="select" :options="config('ehs.inspection_types')" :blank="false" required />
    <div>
        <label class="label">Site photo <span class="text-red-500">*</span></label>
        <input type="file" name="photo" accept="image/*" capture="environment" class="input !py-1.5 text-xs" @change="prev = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null">
        @error('photo')<p class="err">{{ $message }}</p>@enderror
    </div>
    <div class="md:col-span-3"><img x-show="prev" x-cloak :src="prev" alt="Preview" class="max-h-64 rounded-lg"></div>
    <div class="flex flex-wrap gap-2 md:col-span-3">
        <button class="btn btn-primary">📸 Analyse photo with AI</button>
        <button name="demo" value="1" class="btn btn-light" formnovalidate>Demo sample analysis</button>
    </div>
</form>
@endallows
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @forelse ($items as $i)
        <a href="{{ route('ai.photo.show', $i) }}" class="card overflow-hidden hover:shadow-md">
            <img src="{{ route('ai.photo.image', $i) }}" alt="" class="h-40 w-full object-cover" loading="lazy">
            <div class="flex items-center justify-between p-3">
                <div class="min-w-0"><p class="truncate font-semibold">{{ $i->zone?->name ?? 'General area' }}</p><p class="truncate text-xs text-slate-500">{{ $i->inspection_type }} · {{ $i->created_at->format('d M H:i') }} @if ($i->source === 'demo')· demo @endif</p></div>
                <div class="text-right"><p class="text-2xl font-extrabold {{ \App\Support\Ui::score($i->overall_score) }}">{{ $i->overall_score }}</p><x-badge :v="$i->risk_level" /></div>
            </div>
        </a>
    @empty
        <p class="card p-8 text-center text-slate-500 sm:col-span-3">No AI inspections yet.</p>
    @endforelse
</div>
<div class="mt-4">{{ $items->links() }}</div>
@endsection
