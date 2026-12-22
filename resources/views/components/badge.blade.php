@props(['v' => null, 'tone' => null])
<span {{ $attributes->merge(['class' => 'badge '.\App\Support\Ui::tone($tone ?? $v)]) }}>{{ $slot->isEmpty() ? \App\Support\Ui::label($v) : $slot }}</span>
