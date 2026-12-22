@extends('layouts.app')
@section('title', 'Training Matrix')
@section('content')
<x-page-header title="Training & Competency Matrix" subtitle="Required certificates per person, with expiry tracking. Overall compliance: {{ $pct === null ? 'n/a' : $pct.'%' }}">
    <a href="{{ route('registry.index', 'courses') }}" class="btn btn-light btn-sm">🎓 Courses</a>
    @allows('export', 'training')<a href="{{ route('training.index', ['export' => 'csv']) }}" class="btn btn-light btn-sm">⬇ CSV</a>@endallows
</x-page-header>
<p class="no-print mb-3 flex flex-wrap gap-2 text-xs"><span class="badge bg-emerald-100 text-emerald-800">Valid</span><span class="badge bg-amber-100 text-amber-800">Expires ≤ 60 days</span><span class="badge bg-red-100 text-red-700">Expired</span><span class="badge bg-slate-800 text-white">Required — missing</span><span class="text-slate-500">Click a name to manage requirements.</span></p>
<div class="card overflow-x-auto"><table class="w-full text-center">
    <thead class="bg-slate-50"><tr><th class="th sticky left-0 bg-slate-50">Employee</th>@foreach ($courses as $c)<th class="th !text-center"><span class="block max-w-[110px] text-[10px] leading-tight">{{ $c->name }}</span></th>@endforeach</tr></thead>
    <tbody class="divide-y divide-slate-100">
    @foreach ($users as $u)
        <tr><td class="td sticky left-0 bg-white text-left"><a href="{{ route('training.person', $u) }}" class="font-semibold text-amber-700 hover:underline">{{ $u->name }}</a><span class="block text-xs text-slate-500">{{ $u->job_title }}</span></td>
        @foreach ($courses as $c)
            @php $cell = $cells[$u->id][$c->id]; $st = $cell['status']; $rec = $cell['record']; @endphp
            <td class="td"><span class="{{ match ($st) { 'valid' => 'bg-emerald-100 text-emerald-800', 'soon' => 'bg-amber-100 text-amber-800', 'expired' => 'bg-red-100 text-red-700', 'missing' => 'bg-slate-800 text-white', default => 'text-slate-300' } }} badge" title="{{ $rec ? 'Expires '.$rec->expires_on->format('d M Y') : '' }}">{{ $st === 'missing' ? '✕' : ($rec ? $rec->expires_on->format('M y') : '·') }}</span></td>
        @endforeach</tr>
    @endforeach
    </tbody></table></div>
@allows('create', 'training')
<form method="POST" action="{{ route('training.records.store') }}" class="card no-print mt-5 grid gap-3 p-4 md:grid-cols-6">@csrf
    <h2 class="font-bold md:col-span-6">Record completed training</h2>
    <x-field name="user_id" label="Employee" type="select" :options="$users->pluck('name', 'id')->all()" :blank="false" required class="md:col-span-2" />
    <x-field name="course_id" label="Course" type="select" :options="$courses->pluck('name', 'id')->all()" :blank="false" required class="md:col-span-2" />
    <x-field name="completed_on" label="Completed on" type="date" :value="now()->toDateString()" required />
    <x-field name="certificate_no" label="Certificate no." />
    <div class="md:col-span-6"><button class="btn btn-dark btn-sm">Save record (expiry calculated from course validity)</button></div>
</form>
@endallows
@endsection
