@extends('layouts.app')
@section('title', $d['title'])
@section('content')
<x-page-header :title="$d['title']">
    @allows('export', $d['module'])<a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-light btn-sm">⬇ CSV</a>@endallows
    @allows('create', $d['module'])<a href="{{ route('registry.create', $d['key']) }}" class="btn btn-primary">＋ New {{ strtolower($d['singular']) }}</a>@endallows
</x-page-header>
@if (! empty($d['extras_view'])) @include($d['extras_view'], $extras) @endif
<form method="GET" class="card no-print mb-4 flex flex-wrap items-end gap-2 p-3">
    @if (! empty($d['search']))<div class="grow sm:max-w-xs"><label class="label">Search</label><input name="q" value="{{ request('q') }}" class="input" placeholder="Search…"></div>@endif
    @foreach ($filters as $f)<div><label class="label">{{ $f['label'] }}</label><select name="{{ $f['name'] }}" class="input"><option value="">All</option>@foreach ($f['opts'] as $k => $v)<option value="{{ $k }}" @selected(request($f['name']) == $k)>{{ $v }}</option>@endforeach</select></div>@endforeach
    @if (collect($d['fields'])->contains('name', 'zone_id'))<div><label class="label">Zone</label><select name="zone_id" class="input"><option value="">All</option>@foreach ($zones as $id => $n)<option value="{{ $id }}" @selected(request('zone_id') == $id)>{{ $n }}</option>@endforeach</select></div>@endif
    <button class="btn btn-dark btn-sm">Filter</button><a href="{{ route('registry.index', $d['key']) }}" class="btn btn-light btn-sm">Reset</a>
</form>
<div class="card overflow-x-auto">
    <table class="w-full min-w-[640px]">
        <thead class="bg-slate-50"><tr>@foreach ($d['columns'] as $c)<th class="th">{{ $c['label'] }}</th>@endforeach<th class="th"></th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse ($rows as $row)
            <tr class="hover:bg-amber-50/40">
                @foreach ($d['columns'] as $c)
                    @php $v = data_get($row, $c['key']); $type = $c['type'] ?? 'text'; @endphp
                    <td class="td">
                        @switch($type)
                            @case('chips') @foreach ((array) $v as $x)<span class="badge mr-1 bg-slate-100 text-slate-700">{{ $x }}</span>@endforeach @break
                            @case('expiry') @include('partials.expiry', ['date' => $v, 'soon' => $c['soon'] ?? null]) @break
                            @case('badge') @if ($v)<x-badge :v="$v" />@endif @break
                            @case('bool') {{ $v ? 'Yes' : 'No' }} @break
                            @case('datetime') {{ $v?->format('d M Y H:i') }} @break
                            @case('month') {{ $v?->format('M Y') }} @break
                            @case('number') {{ is_numeric($v) ? number_format($v) : $v }} @break
                            @case('stars') {{ $v ? str_repeat('★', (int) $v).str_repeat('☆', 5 - (int) $v) : '—' }} @break
                            @case('stock') @if ($row->quantity !== null) {{ $row->quantity }} / min {{ $row->min_quantity ?? 0 }} @if ($row->isLowStock())<x-badge tone="pending">Low</x-badge>@endif @else — @endif @break
                            @case('drilltime') @if ($v){{ $v }}s @if ($row->passed() !== null)<x-badge :v="$row->passed() ? 'pass' : 'fail'">{{ $row->passed() ? 'Within target' : 'Over target' }}</x-badge>@endif @else — @endif @break
                            @default
                                @php $t = is_array($v) ? implode(', ', $v) : ($v instanceof \DateTimeInterface ? $v->format('d M Y') : (string) $v); if (! empty($c['limit'])) $t = \Illuminate\Support\Str::limit($t, $c['limit']); @endphp
                                @if (! empty($c['link']))<a href="{{ route('registry.show', [$d['key'], $row->id]) }}" class="font-semibold text-amber-700 hover:underline">{{ $t ?: '—' }}</a>@else {{ $t !== '' ? $t : '—' }} @endif
                        @endswitch
                    </td>
                @endforeach
                <td class="td text-right"><a href="{{ route('registry.show', [$d['key'], $row->id]) }}" class="btn btn-light btn-sm">Open</a></td>
            </tr>
        @empty
            <tr><td colspan="{{ count($d['columns']) + 1 }}" class="td py-10 text-center text-slate-500">Nothing here yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $rows->links() }}</div>
@endsection
