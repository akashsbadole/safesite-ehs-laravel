@props(['points' => [], 'counts' => null])
{{-- 5x5 risk matrix. $points: [['n'=>1,'l'=>3,'s'=>4]]  or $counts[l][s] = n --}}
<div class="inline-block">
    <div class="flex">
        <div class="flex w-6 items-center justify-center"><span class="-rotate-90 whitespace-nowrap text-[10px] font-bold uppercase text-slate-500">Likelihood</span></div>
        <div>
            @for ($l = 5; $l >= 1; $l--)
                <div class="flex">
                    @for ($s = 1; $s <= 5; $s++)
                        @php $score = $l * $s; $here = collect($points)->where('l', $l)->where('s', $s)->pluck('n'); $cnt = $counts[$l][$s] ?? 0; @endphp
                        <div class="m-0.5 flex h-12 w-12 flex-wrap items-center justify-center gap-0.5 rounded text-[11px] font-bold {{ \App\Support\Ui::riskTone($score) }}" title="Likelihood {{ $l }} × Severity {{ $s }} = {{ $score }}">
                            @foreach ($here as $n)<span class="flex h-5 w-5 items-center justify-center rounded-full bg-slate-900 text-[10px] text-white">{{ $n }}</span>@endforeach
                            @if ($cnt)<span class="flex h-6 min-w-[1.5rem] items-center justify-center rounded-full bg-slate-900 px-1 text-xs text-white">{{ $cnt }}</span>@endif
                        </div>
                    @endfor
                </div>
            @endfor
            <p class="mt-1 text-center text-[10px] font-bold uppercase text-slate-500">Severity →</p>
        </div>
    </div>
</div>
