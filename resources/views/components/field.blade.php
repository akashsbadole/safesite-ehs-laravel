@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'options' => [], 'required' => false, 'hint' => null, 'rows' => 3, 'blank' => true])
@php
    $id = 'f_'.preg_replace('/[^a-z0-9_]/i', '_', $name);
    $dot = preg_replace('/\[(.*?)\]/', '.$1', $name);
    $val = old($dot, $value);
    if ($options instanceof \Illuminate\Support\Collection) { $options = $options->all(); }
    if ($type === 'select' || $type === 'multi') { $options = array_is_list($options) ? array_combine($options, $options) : $options; }
@endphp
<div {{ $attributes->only('class') }}>
    @if ($label && $type !== 'bool')
        <label for="{{ $id }}" class="label">{{ $label }}@if ($required) <span class="text-red-500">*</span>@endif</label>
    @endif
    @switch($type)
        @case('textarea')
            <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" class="input" @required($required)>{{ $val }}</textarea>
            @break
        @case('select')
            <select id="{{ $id }}" name="{{ $name }}" class="input" @required($required) {{ $attributes->except('class') }}>
                @if ($blank)<option value="">—</option>@endif
                @foreach ($options as $k => $v)<option value="{{ $k }}" @selected((string) $val === (string) $k)>{{ $v }}</option>@endforeach
            </select>
            @break
        @case('multi')
            <div class="flex flex-wrap gap-2" id="{{ $id }}">
                @foreach ($options as $k => $v)
                    <label class="flex min-h-[36px] cursor-pointer items-center gap-2 rounded-full border border-slate-300 bg-white px-3 text-xs font-medium has-[:checked]:border-amber-500 has-[:checked]:bg-amber-100">
                        <input type="checkbox" name="{{ $name }}[]" value="{{ $k }}" class="h-4 w-4 accent-amber-500" @checked(in_array($k, (array) $val, true) || in_array((string) $k, array_map('strval', (array) $val), true))>{{ $v }}
                    </label>
                @endforeach
            </div>
            @break
        @case('bool')
            <label class="flex min-h-[40px] items-center gap-2 text-sm font-medium"><input type="hidden" name="{{ $name }}" value="0"><input id="{{ $id }}" type="checkbox" name="{{ $name }}" value="1" class="h-5 w-5 accent-amber-500" @checked((bool) $val)> {{ $label }}</label>
            @break
        @case('lines')
            <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" class="input">{{ is_array($val) ? implode("\n", $val) : $val }}</textarea>
            @break
        @case('datetime')
            <input id="{{ $id }}" type="datetime-local" name="{{ $name }}" value="{{ $val instanceof \DateTimeInterface ? $val->format('Y-m-d\TH:i') : $val }}" class="input" @required($required)>
            @break
        @case('date')
            <input id="{{ $id }}" type="date" name="{{ $name }}" value="{{ $val instanceof \DateTimeInterface ? $val->format('Y-m-d') : $val }}" class="input" @required($required)>
            @break
        @default
            <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ $type === 'password' ? '' : $val }}" class="input" @required($required) {{ $attributes->except('class') }}>
    @endswitch
    @if ($hint)<p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>@endif
    @error($dot)<p class="err">{{ $message }}</p>@enderror
</div>
