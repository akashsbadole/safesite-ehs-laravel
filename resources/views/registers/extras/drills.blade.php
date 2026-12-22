<div class="mb-4 rounded-xl border p-4 {{ $overdue ? 'border-amber-300 bg-amber-50' : 'border-emerald-300 bg-emerald-50' }}">
    <p class="font-bold">{{ $last ? 'Last drill: '.$last->type.' on '.$last->held_at->format('d M Y').' ('.$days.' days ago)' : 'No drill recorded yet' }}</p>
    <p class="text-sm">{{ $overdue ? 'Overdue — policy requires a drill at least every '.config('ehs.drill_interval_days').' days.' : 'Within the '.config('ehs.drill_interval_days').'-day drill policy.' }}</p>
</div>
