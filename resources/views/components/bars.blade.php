@props(['labels', 'series', 'height' => 150])
{{-- Grouped bar chart as inline SVG. series: [['name'=>..,'color'=>'#hex','values'=>[...]]] --}}
@php
    $max = max(1, collect($series)->flatMap(fn ($s) => $s['values'])->max());
    $n = count($labels); $m = count($series); $w = 600; $pad = 24; $slot = ($w - $pad) / max(1, $n); $bar = max(4, ($slot - 8) / max(1, $m));
@endphp
<svg viewBox="0 0 {{ $w }} {{ $height + 28 }}" class="w-full" role="img" aria-label="Bar chart">
    @foreach ([0, .5, 1] as $g)<line x1="{{ $pad }}" x2="{{ $w }}" y1="{{ $height - $g * ($height - 10) }}" y2="{{ $height - $g * ($height - 10) }}" stroke="#e2e8f0" stroke-width="1"/><text x="0" y="{{ $height - $g * ($height - 10) + 4 }}" font-size="10" fill="#94a3b8">{{ round($max * $g) }}</text>@endforeach
    @foreach ($labels as $i => $l)
        @foreach ($series as $k => $s)
            @php $v = $s['values'][$i] ?? 0; $h = $v / $max * ($height - 10); $x = $pad + $i * $slot + 4 + $k * $bar; @endphp
            <rect x="{{ $x }}" y="{{ $height - $h }}" width="{{ $bar - 1 }}" height="{{ $h }}" rx="2" fill="{{ $s['color'] }}"><title>{{ $s['name'] }} {{ $l }}: {{ $v }}</title></rect>
        @endforeach
        <text x="{{ $pad + $i * $slot + $slot / 2 }}" y="{{ $height + 16 }}" text-anchor="middle" font-size="10" fill="#64748b">{{ $l }}</text>
    @endforeach
</svg>
<div class="mt-1 flex gap-4 text-xs text-slate-600">@foreach ($series as $s)<span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm" style="background: {{ $s['color'] }}"></span>{{ $s['name'] }}</span>@endforeach</div>
