@php $trail = $model->auditTrail(); @endphp
@if ($trail->count())
<details class="card p-4 text-sm"><summary class="cursor-pointer font-bold">Audit trail ({{ $trail->count() }})</summary>
    <ul class="mt-3 space-y-2">
        @foreach ($trail as $l)
            <li class="border-l-2 border-slate-300 pl-3"><b>{{ ucfirst($l->action) }}</b> by {{ $l->user?->name ?? 'system' }} · <span class="text-slate-500">{{ $l->created_at->format('d M Y H:i') }}</span>
                @if ($l->action === 'updated' && $l->changes)<p class="text-xs text-slate-500">{{ collect($l->changes)->map(fn ($v, $k) => $k.': '.(is_array($v) ? json_encode($v) : \Illuminate\Support\Str::limit((string) $v, 40)))->implode(' · ') }}</p>@endif</li>
        @endforeach
    </ul>
</details>
@endif
