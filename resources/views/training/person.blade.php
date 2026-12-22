@extends('layouts.app')
@section('title', $u->name)
@section('content')
<x-page-header :title="$u->name" :subtitle="($u->job_title ?: $u->roleLabel()).' · training record'"><a href="{{ route('training.index') }}" class="btn btn-light">← Matrix</a></x-page-header>
<div class="grid gap-4 lg:grid-cols-2">
    <form method="POST" action="{{ route('training.requirements', $u) }}" class="card space-y-3 p-5">@csrf @method('PUT')
        <h2 class="font-bold">Required courses</h2>
        @php $req = $u->requirements->pluck('id')->all(); @endphp
        @foreach ($courses as $c)<label class="flex min-h-[36px] items-center gap-2 text-sm"><input type="checkbox" name="courses[]" value="{{ $c->id }}" class="h-5 w-5 accent-amber-500" @checked(in_array($c->id, $req))> {{ $c->name }} <span class="text-xs text-slate-500">({{ $c->valid_months }} months)</span></label>@endforeach
        @allows('update', 'training')<button class="btn btn-primary btn-sm">Save requirements</button>@endallows
    </form>
    <div class="card p-5"><h2 class="mb-3 font-bold">Certificates</h2>
        @forelse ($u->trainingRecords->sortByDesc('completed_on') as $rec)
            <div class="mb-2 flex items-center justify-between rounded-lg border border-slate-200 p-2 text-sm"><div><b>{{ $rec->course->name }}</b><br><span class="text-xs text-slate-500">Completed {{ $rec->completed_on->format('d M Y') }} @if ($rec->certificate_no)· {{ $rec->certificate_no }}@endif</span></div>
                <div class="flex items-center gap-2">@include('partials.expiry', ['date' => $rec->expires_on])@allows('delete', 'training')<form method="POST" action="{{ route('training.records.destroy', $rec) }}" onsubmit="return confirm('Delete record?')">@csrf @method('DELETE')<button class="btn btn-light btn-sm">✕</button></form>@endallows</div></div>
        @empty<p class="text-sm text-slate-500">No certificates recorded.</p>@endforelse
    </div>
</div>
@endsection
