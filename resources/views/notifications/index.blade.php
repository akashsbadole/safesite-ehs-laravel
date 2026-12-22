@extends('layouts.app')
@section('title', 'Notifications')
@section('content')
<x-page-header title="Notifications"><form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn btn-light btn-sm">Mark all as read</button></form></x-page-header>
<div class="card divide-y divide-slate-100">
@forelse ($items as $n)
    <a href="{{ route('notifications.open', $n->id) }}" class="flex items-start gap-3 p-3 hover:bg-amber-50 {{ $n->read_at ? 'opacity-60' : '' }}"><span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full {{ $n->read_at ? 'bg-slate-300' : 'bg-red-500' }}"></span>
        <span class="min-w-0 flex-1"><b class="block text-sm">{{ $n->data['title'] ?? 'Notification' }}</b><span class="text-sm text-slate-600">{{ $n->data['body'] ?? '' }}</span></span><span class="shrink-0 text-xs text-slate-500">{{ $n->created_at->diffForHumans() }}</span></a>
@empty<p class="p-8 text-center text-slate-500">You're all caught up.</p>@endforelse
</div>
<div class="mt-4">{{ $items->links() }}</div>
@endsection
