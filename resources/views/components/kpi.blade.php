@props(['label', 'value', 'sub' => null, 'tone' => 'slate', 'href' => null, 'icon' => null])
@php
    $tones = [
        'slate' => ['bar' => 'bg-slate-400', 'glow' => 'bg-slate-400', 'icon' => 'bg-slate-100 text-slate-700', 'ring' => 'hover:border-slate-300'],
        'amber' => ['bar' => 'bg-amber-500', 'glow' => 'bg-amber-400', 'icon' => 'bg-amber-50 text-amber-700', 'ring' => 'hover:border-amber-300'],
        'emerald' => ['bar' => 'bg-emerald-500', 'glow' => 'bg-emerald-400', 'icon' => 'bg-emerald-50 text-emerald-700', 'ring' => 'hover:border-emerald-300'],
        'red' => ['bar' => 'bg-red-500', 'glow' => 'bg-red-400', 'icon' => 'bg-red-50 text-red-700', 'ring' => 'hover:border-red-300'],
        'sky' => ['bar' => 'bg-sky-500', 'glow' => 'bg-sky-400', 'icon' => 'bg-sky-50 text-sky-700', 'ring' => 'hover:border-sky-300'],
    ];
    $t = $tones[$tone] ?? $tones['slate'];
    $icons = ['Safe Man-Hours'=>'⏱','Days without LTI'=>'🛡','Average Site Safety Score'=>'📊','Open Critical Hazards'=>'⚠','Checklist Completion %'=>'✓','TRIR'=>'📉','Open CAPA'=>'◎','Permits'=>'🪪'];
    $iconChar = $icon ?? (collect($icons)->first(fn($v,$k) => str_contains($label,$k)) ?? '•');
@endphp
<{{ $href ? 'a href='.e($href) : 'div' }} class="kpi-premium group block {{ $href ? 'cursor-pointer '.$t['ring'] : '' }} sm:min-w-0">
    <span class="kpi-glow {{ $t['glow'] }}"></span>
    <div class="relative flex items-start justify-between gap-3">
        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500 sm:text-xs">{{ $label }}</p>
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $t['icon'] }} text-base">{{ $iconChar }}</span>
    </div>
    <p class="relative mt-3 text-3xl font-black tracking-tight text-slate-950 sm:text-4xl">{{ $value }}</p>
    @if ($sub)<p class="relative mt-2 text-xs leading-relaxed text-slate-500 sm:text-[13px]">{{ $sub }}</p>@endif
    <div class="relative mt-4 flex items-center gap-2">
        <span class="h-1.5 w-12 rounded-full {{ $t['bar'] }}"></span>
        <span class="h-1.5 w-1.5 rounded-full bg-slate-200"></span>
        @if($href)<span class="ml-auto text-[11px] font-semibold text-slate-400 transition group-hover:text-slate-700">Open →</span>@endif
    </div>
</{{ $href ? 'a' : 'div' }}>
