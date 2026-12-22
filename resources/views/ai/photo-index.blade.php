@extends('layouts.app')
@section('title', 'AI Photo Inspection')
@section('content')
<x-page-header title="AI Photo Safety Inspection" subtitle="Upload or capture a site photo — the vision model detects hazards, scores risk and cites standards.">
    <span class="badge {{ $aiOn ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $aiOn ? 'AI connected' : 'No AI key — demo mode' }}</span>
</x-page-header>
@allows('create', 'ai')
<form method="POST" action="{{ route('ai.photo.store') }}" enctype="multipart/form-data" class="card mb-6 grid gap-4 p-5 md:grid-cols-3"
      x-data="{ prev: null, over: false, name: '', pick(file){ if(!file) return; this.name=file.name; this.prev=URL.createObjectURL(file); }, drop(e){ this.over=false; const f=e.dataTransfer.files[0]; if(!f) return; const dt=new DataTransfer(); dt.items.add(f); $refs.photo.files=dt.files; this.pick(f); } }">
    @csrf
    <x-field name="zone_id" label="Plant zone / area" type="select" :options="$zones" />
    <x-field name="inspection_type" label="Inspection type" type="select" :options="config('ehs.inspection_types')" :blank="false" required />
    <div>
        <label class="label">Site photo <span class="text-red-500">*</span></label>
        <div class="relative cursor-pointer rounded-xl border-2 border-dashed p-4 text-center transition" :class="over ? 'border-amber-500 bg-amber-50' : 'border-slate-300 bg-slate-50'"
             @dragover.prevent="over=true" @dragleave.prevent="over=false" @drop.prevent="drop($event)" @click="$refs.photo.click()">
            <input x-ref="photo" type="file" name="photo" accept="image/*" capture="environment" class="sr-only" @change="pick($event.target.files[0])">
            <p class="text-sm font-semibold text-slate-700">Drop a photo here, or tap to upload / capture</p>
            <p class="mt-1 text-xs text-slate-500" x-text="name ? name : 'JPG/PNG/WebP • mobile rear-camera supported'"></p>
        </div>
        @error('photo')<p class="err">{{ $message }}</p>@enderror
    </div>
    <div class="md:col-span-3" x-show="prev" x-cloak>
        <p class="label">Preview</p>
        <img :src="prev" alt="Preview" class="max-h-72 rounded-lg border border-slate-200 object-contain">
    </div>
    <div class="flex flex-wrap gap-2 md:col-span-3">
        <button class="btn btn-primary">📷 Analyse photo with AI</button>
        <button name="demo" value="1" class="btn btn-light" formnovalidate>Demo sample analysis</button>
        <p class="self-center text-xs text-slate-500">Tip: use a clear, well-lit photo of the area or equipment.</p>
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
