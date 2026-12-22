@php $s = \App\Support\Expiry::status($date, $soon ?? null); $n = \App\Support\Expiry::days($date); @endphp
@if ($date)
    {{ \Carbon\Carbon::parse($date)->format('d M Y') }}
    <x-badge :tone="$s">{{ $s === 'expired' ? abs($n).'d overdue' : ($s === 'soon' ? 'in '.$n.'d' : 'Valid') }}</x-badge>
@else — @endif
