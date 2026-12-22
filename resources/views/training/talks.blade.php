@extends('layouts.app')
@section('title', 'Toolbox Talks')
@section('content')
<x-page-header title="Toolbox Talks" subtitle="Short safety briefings with attendance records — generate content with AI in seconds.">
    @allows('ai', 'ai')<a href="{{ route('ai.tools') }}" class="btn btn-dark">✨ AI generate</a>@endallows
    @allows('create', 'talks')<a href="{{ route('talks.create') }}" class="btn btn-primary">＋ Record talk</a>@endallows
</x-page-header>
<div class="card overflow-x-auto"><table class="w-full min-w-[640px]">
    <thead class="bg-slate-50"><tr><th class="th">Date</th><th class="th">Topic</th><th class="th">Conducted by</th><th class="th">Zone</th><th class="th">Attendees</th></tr></thead>
    <tbody class="divide-y divide-slate-100">
    @forelse ($items as $t)<tr class="hover:bg-amber-50/40"><td class="td">{{ $t->held_at->format('d M Y H:i') }}</td><td class="td"><a class="font-semibold text-amber-700 hover:underline" href="{{ route('talks.show', $t) }}">{{ $t->topic }}</a>@if ($t->source !== 'manual')<span class="badge ml-1 bg-violet-100 text-violet-800">AI</span>@endif</td><td class="td">{{ $t->conductor?->name }}</td><td class="td">{{ $t->zone?->name ?? '—' }}</td><td class="td">{{ $t->attendees_count }}</td></tr>
    @empty<tr><td colspan="5" class="td py-10 text-center text-slate-500">No talks recorded.</td></tr>@endforelse
    </tbody></table></div>
<div class="mt-4">{{ $items->links() }}</div>
@endsection
