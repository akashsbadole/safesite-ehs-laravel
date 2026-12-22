@props(['label', 'value', 'sub' => null, 'tone' => 'slate', 'href' => null])
@php $c = ['slate' => 'bg-slate-100 text-slate-700', 'amber' => 'bg-amber-100 text-amber-700', 'emerald' => 'bg-emerald-100 text-emerald-700', 'red' => 'bg-red-100 text-red-700', 'sky' => 'bg-sky-100 text-sky-700'][$tone]; @endphp
<{{ $href ? 'a href='.$href : 'div' }} class="card block p-4 {{ $href ? 'hover:bg-amber-50' : '' }}">
    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</p>
    <p class="mt-1 text-3xl font-extrabold leading-none">{{ $value }}</p>
    @if ($sub)<p class="mt-1.5 text-xs text-slate-500">{{ $sub }}</p>@endif
    <span class="mt-2 inline-block h-1 w-10 rounded-full {{ $c }}"></span>
</{{ $href ? 'a' : 'div' }}>
