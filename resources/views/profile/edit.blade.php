@extends('layouts.app')
@section('title', 'Profile')
@section('content')
<x-page-header title="My profile" :subtitle="$user->email.' · '.$user->roleLabel()" />
<div class="grid gap-4 lg:grid-cols-2">
<form method="POST" action="{{ route('profile.update') }}" class="card space-y-4 p-5">@csrf @method('PUT')
    <h2 class="font-bold">Details &amp; password</h2>
    <x-field name="name" label="Name" :value="$user->name" required /><x-field name="phone" label="Phone" :value="$user->phone" />
    <x-field name="current_password" label="Current password (to change password)" type="password" autocomplete="current-password" />
    <x-field name="password" label="New password" type="password" autocomplete="new-password" /><x-field name="password_confirmation" label="Confirm new password" type="password" />
    <button class="btn btn-primary">Save profile</button>
</form>
<div class="card space-y-3 p-5"><h2 class="font-bold">API tokens</h2>
    <p class="text-sm text-slate-600">Use a token as <code>Authorization: Bearer …</code> against <code>/api/v1</code> (see the README). Tokens are shown once and stored hashed.</p>
    @if (session('status') && str_contains(session('status'), 'ehs_'))<p class="break-all rounded-lg bg-amber-50 p-2 text-xs font-mono">{{ session('status') }}</p>@endif
    @forelse ($tokens as $t)<div class="flex items-center justify-between rounded-lg border border-slate-200 p-2 text-sm"><span><b>{{ $t->name }}</b> <span class="text-xs text-slate-500">· {{ $t->last_used_at ? 'used '.$t->last_used_at->diffForHumans() : 'never used' }}</span></span><form method="POST" action="{{ route('profile.tokens.destroy', $t) }}" onsubmit="return confirm('Revoke token?')">@csrf @method('DELETE')<button class="btn btn-light btn-sm">Revoke</button></form></div>@empty<p class="text-sm text-slate-500">No tokens yet.</p>@endforelse
    <form method="POST" action="{{ route('profile.tokens.store') }}" class="flex gap-2">@csrf<input name="name" class="input" placeholder="Token name, e.g. Power BI" required><button class="btn btn-dark btn-sm">Create</button></form>
</div></div>
@endsection
