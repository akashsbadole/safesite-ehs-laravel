@props(['title', 'subtitle' => null])
<div class="no-print mb-5 flex flex-col md:flex-row items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight">{{ $title }}</h1>
        @if ($subtitle)<p class="mt-0.5 text-sm text-slate-600">{{ $subtitle }}</p>@endif
    </div>
    <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
</div>
