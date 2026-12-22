@extends('layouts.app')
@section('title', $i->template->name)
@section('content')
@php $done = $i->status === 'completed'; @endphp
<x-page-header :title="$i->template->name" :subtitle="($i->zone?->name ?? 'No zone').' · '.$i->inspector?->name.' · started '.$i->started_at->format('d M Y H:i')">
    <a href="{{ route('inspections.index') }}" class="btn btn-light">← Back</a>
    @if ($done)<button onclick="window.print()" class="btn btn-light">🖨 Print</button>@endif
    @allows('delete', 'inspections')<form method="POST" action="{{ route('inspections.destroy', $i) }}" onsubmit="return confirm('Delete inspection?')">@csrf @method('DELETE')<button class="btn btn-danger">Delete</button></form>@endallows
</x-page-header>
@if ($done)
    <div class="card mb-4 flex items-center gap-4 p-4"><p class="text-5xl font-extrabold {{ \App\Support\Ui::score($i->score) }}">{{ $i->score }}%</p><div><p class="font-semibold">Completed {{ $i->completed_at->format('d M Y H:i') }}</p><p class="text-sm text-slate-600">{{ $i->responses->where('result', 'fail')->count() }} failed · {{ $i->responses->where('result', 'pass')->count() }} passed · {{ $i->responses->where('result', 'na')->count() }} N/A</p></div></div>
@endif
<form method="POST" action="{{ route('inspections.save', $i) }}" enctype="multipart/form-data" class="space-y-4">
    @csrf
    @foreach ($sections as $section => $responses)
        <section class="card p-4"><h2 class="mb-3 font-bold">{{ $section }}</h2>
            <ul class="space-y-3">
            @foreach ($responses as $resp)
                <li class="rounded-xl border p-3 {{ $resp->result === 'fail' ? 'border-red-300 bg-red-50/50' : 'border-slate-200' }}" x-data="{ res: '{{ old("r.{$resp->id}.result", $resp->result) }}' }">
                    <p class="text-sm font-semibold">{{ $resp->item->text }} @if ($resp->item->critical)<span class="ml-1 rounded bg-slate-900 px-1.5 py-0.5 text-[10px] font-bold uppercase text-amber-400">Critical</span>@endif</p>
                    @if ($done)
                        <p class="mt-1"><x-badge :v="$resp->result ?? 'pending'" /> {{ $resp->note }}</p>
                        @foreach ($resp->attachments as $a)<a href="{{ route('attachments.show', $a) }}" target="_blank"><img src="{{ route('attachments.show', $a) }}" class="mt-2 h-24 rounded" alt="Evidence"></a>@endforeach
                        @if ($resp->capa_id)<a href="{{ route('capas.show', $resp->capa_id) }}" class="mt-1 inline-block text-xs text-amber-700 hover:underline">CAPA raised →</a>@endif
                    @else
                        <div class="mt-2 grid grid-cols-3 sm:grid-cols-1 gap-2">
                            @foreach (['pass' => ['✓ Pass', 'peer-checked:bg-emerald-600 peer-checked:text-white'], 'fail' => ['✕ Fail', 'peer-checked:bg-red-600 peer-checked:text-white'], 'na' => ['– N/A', 'peer-checked:bg-slate-600 peer-checked:text-white']] as $val => [$lbl, $on])
                                <label class="cursor-pointer"><input type="radio" name="r[{{ $resp->id }}][result]" value="{{ $val }}" class="peer sr-only" x-model="res"><span class="btn btn-light w-full {{ $on }}">{{ $lbl }}</span></label>
                            @endforeach
                        </div>
                        @error("r.{$resp->id}.result")<p class="err">{{ $message }}</p>@enderror
                        <div x-show="res === 'fail'" x-cloak class="mt-3 space-y-2">
                            <textarea name="r[{{ $resp->id }}][note]" rows="2" class="input" placeholder="Describe the failure (required)">{{ old("r.{$resp->id}.note", $resp->note) }}</textarea>
                            @error("r.{$resp->id}.note")<p class="err">{{ $message }}</p>@enderror
                            <label class="label">Photo evidence <span class="text-red-500">*</span></label>
                            <input type="file" name="evidence[{{ $resp->id }}]" accept="image/*" capture="environment" class="input !py-1.5 text-xs">
                            @error("r.{$resp->id}.evidence")<p class="err">{{ $message }}</p>@enderror
                            <p class="text-xs text-slate-500">Note and photo evidence are required for failed items. A CAPA will be raised automatically on completion.</p>
                        </div>
                        <input type="hidden" name="r[{{ $resp->id }}][note]" value="{{ $resp->note }}" x-bind:disabled="res === 'fail'">
                    @endif
                </li>
            @endforeach
            </ul></section>
    @endforeach
    @if (! $done)
        <div class="card p-4"><x-field name="notes" label="Overall notes" type="textarea" :rows="2" :value="$i->notes" /></div>
        <div class="flex flex-wrap gap-2"><button class="btn btn-light" name="complete" value="0">Save progress</button><button class="btn btn-primary" name="complete" value="1">Complete inspection</button></div>
    @else
        @if ($i->notes)<div class="card p-4 text-sm"><b>Notes:</b> {{ $i->notes }}</div>@endif
    @endif
</form>
@endsection
