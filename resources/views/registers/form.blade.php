@extends('layouts.app')
@section('title', ($item ? 'Edit ' : 'New ').$d['singular'])
@section('content')
<x-page-header :title="($item ? 'Edit ' : 'New ').$d['singular']"><a href="{{ route('registry.index', $d['key']) }}" class="btn btn-light">Cancel</a></x-page-header>
@if (! $item && ($d['ai'] ?? null) === 'chemical')
    <div class="card mb-4 flex flex-wrap items-center gap-2 p-3 text-sm" x-data="{ busy: false, msg: '' }">
        <span class="font-semibold">✨ AI chemical profile:</span>
        <input id="ai_name" class="input sm:w-64" placeholder="Chemical name, e.g. Acetone">
        <button type="button" class="btn btn-dark btn-sm" :disabled="busy" @click="
            busy = true; msg = '';
            fetch('{{ route('ai.run', 'chemical') }}', {method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content}, body: JSON.stringify({name: document.getElementById('ai_name').value})})
            .then(r => r.json()).then(j => {
                if (!j.data) { msg = j.error || 'No result'; return; }
                const d = j.data; const set = (n, v) => { const e = document.querySelector('[name=' + n + ']'); if (e) e.value = v; };
                document.getElementById('f_name').value = document.getElementById('ai_name').value;
                set('storage_notes', d.storage_notes); set('first_aid', d.first_aid); set('spill_response', d.spill_response);
                document.querySelectorAll('input[name=\'hazard_classes[]\']').forEach(c => c.checked = (d.hazard_classes || []).includes(c.value));
                document.querySelectorAll('input[name=\'ppe[]\']').forEach(c => c.checked = (d.ppe || []).includes(c.value));
                msg = (j.offline ? 'Offline library result. ' : 'AI result. ') + 'Verify against the supplier SDS before saving.';
            }).catch(() => msg = 'Request failed').finally(() => busy = false)">Fill from AI</button>
        <span class="text-xs text-slate-500" x-text="msg"></span>
    </div>
@endif
<form method="POST" action="{{ $item ? route('registry.update', [$d['key'], $item->id]) : route('registry.store', $d['key']) }}" class="card grid gap-4 p-5 md:grid-cols-2">
    @csrf
    @if ($item) @method('PUT') @endif
    @foreach ($fields as $f)
        @php
            $val = $item ? $item->{$f['name']} : (($f['default'] ?? null) === '@now' ? now()->format('Y-m-d\TH:i') : ($f['type'] === 'bool' ? true : null));
            $ftype = $f['type'] === 'zone' ? 'select' : $f['type'];
        @endphp
        <x-field :name="$f['name']" :label="$f['label']" :type="$ftype" :value="$val" :options="$f['options_resolved']" :required="str_contains($f['rules'], 'required')" :class="$f['class'] ?? ''" />
    @endforeach
    <div class="md:col-span-2"><button class="btn btn-primary">{{ $item ? 'Save changes' : 'Create '.strtolower($d['singular']) }}</button></div>
</form>
@endsection
