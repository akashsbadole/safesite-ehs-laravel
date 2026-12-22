@extends('layouts.app')
@section('title', $d['singular'])
@section('content')
@php $first = $d['columns'][0]['key']; $heading = data_get($item, $first); $heading = $heading instanceof \DateTimeInterface ? $heading->format('d M Y H:i') : $heading; @endphp
<x-page-header :title="(string) \Illuminate\Support\Str::limit((string) $heading, 80)" :subtitle="$d['title']">
    <a href="{{ route('registry.index', $d['key']) }}" class="btn btn-light">← Back</a>
    @foreach ($d['actions'] ?? [] as $k => $a)@allows($a['verb'] ?? 'update', $d['module'])<form method="POST" action="{{ route('registry.action', [$d['key'], $item->id, $k]) }}">@csrf<button class="btn btn-success">{{ $a['label'] }}</button></form>@endallows @endforeach
    @allows('update', $d['module'])<a href="{{ route('registry.edit', [$d['key'], $item->id]) }}" class="btn btn-dark">Edit</a>@endallows
    @allows('delete', $d['module'])<form method="POST" action="{{ route('registry.destroy', [$d['key'], $item->id]) }}" onsubmit="return confirm('Delete permanently?')">@csrf @method('DELETE')<button class="btn btn-danger">Delete</button></form>@endallows
</x-page-header>
<div class="grid gap-4 lg:grid-cols-3">
    <div class="space-y-4 lg:col-span-2">
        <dl class="card grid gap-x-6 gap-y-4 p-5 sm:grid-cols-2">
            @foreach ($fields as $f)
                @php $v = $item->{$f['name']}; @endphp
                <div class="{{ in_array($f['type'], ['textarea', 'lines', 'multi']) ? 'sm:col-span-2' : '' }}">
                    <dt class="label">{{ $f['label'] }}</dt>
                    <dd class="text-sm">
                        @switch($f['type'])
                            @case('multi') @forelse ((array) $v as $x)<span class="badge mr-1 bg-slate-100 text-slate-700">{{ $x }}</span>@empty — @endforelse @break
                            @case('lines') @if ($v)<ul class="list-disc pl-5">@foreach ((array) $v as $x)<li>{{ $x }}</li>@endforeach</ul>@else — @endif @break
                            @case('zone') {{ $item->zone?->name ?? '—' }} @break
                            @case('bool') {{ $v ? 'Yes' : 'No' }} @break
                            @case('date') @if (str_contains($f['name'], 'expir') || str_contains($f['name'], 'due')) @include('partials.expiry', ['date' => $v]) @else {{ $v?->format('d M Y') ?? '—' }} @endif @break
                            @case('datetime') {{ $v?->format('d M Y H:i') ?? '—' }} @break
                            @case('select') @if (in_array($f['name'], ['status', 'severity', 'type', 'kind']) && $v)<x-badge :v="$v" />@else {{ $f['options_resolved'][$v] ?? ($v ?: '—') }} @endif @break
                            @default <span class="whitespace-pre-line">{{ $v !== null && $v !== '' ? $v : '—' }}</span>
                        @endswitch
                    </dd>
                </div>
            @endforeach
        </dl>
        @if (method_exists($item, 'logs') && $item->logs->count())
            <div class="card p-4"><h3 class="mb-2 font-bold">Inspection / service history</h3>
                @foreach ($item->logs->take(10) as $l)<p class="text-sm">{{ $l->performed_on->format('d M Y') }} — <x-badge :v="$l->result" /> {{ $l->notes }} <span class="text-xs text-slate-500">({{ $l->user?->name }})</span></p>@endforeach
            </div>
        @endif
    </div>
    <div class="space-y-4">
        @if (method_exists($item, 'attachments')) @include('partials.attachments', ['model' => $item, 'module' => $d['module']]) @endif
        @if (method_exists($item, 'auditTrail')) @include('partials.audit', ['model' => $item]) @endif
    </div>
</div>
@endsection
