@if (count($conflicts))
<div class="mb-4 rounded-xl border border-red-300 bg-red-50 p-4">
    <p class="font-bold text-red-800">⚠ {{ count($conflicts) }} storage incompatibility {{ count($conflicts) === 1 ? 'conflict' : 'conflicts' }}</p>
    <ul class="mt-2 space-y-1 text-sm text-red-900">@foreach ($conflicts as $c)<li><b>{{ $c['zone'] }}:</b> {{ $c['a'] }} ↔ {{ $c['b'] }} — {{ $c['reason'] }}</li>@endforeach</ul>
</div>
@endif
