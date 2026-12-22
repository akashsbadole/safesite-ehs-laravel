@extends('layouts.app')
@section('title', 'Users')
@section('content')
<x-page-header title="Users & Roles" subtitle="Role-based access: Administrator · EHS Manager · Supervisor · Worker · Auditor (read-only).">
    @allows('create', 'users')<a href="{{ route('users.create') }}" class="btn btn-primary">＋ New user</a>@endallows
</x-page-header>
<div class="card overflow-x-auto"><table class="w-full min-w-[700px]">
    <thead class="bg-slate-50"><tr><th class="th">Name</th><th class="th">Email</th><th class="th">Role</th><th class="th">Site</th><th class="th">Last sign-in</th><th class="th">Status</th><th class="th"></th></tr></thead>
    <tbody class="divide-y divide-slate-100">
    @foreach ($items as $u)
        <tr class="{{ $u->is_active ? '' : 'opacity-50' }}"><td class="td font-semibold">{{ $u->name }}<span class="block text-xs font-normal text-slate-500">{{ $u->job_title }}</span></td><td class="td">{{ $u->email }}</td><td class="td"><span class="badge bg-slate-100 text-slate-700">{{ $u->roleLabel() }}</span></td><td class="td">{{ $u->site?->name ?? 'All sites' }}</td><td class="td text-xs">{{ $u->last_login_at?->diffForHumans() ?? 'never' }}</td><td class="td"><x-badge :tone="$u->is_active ? 'valid' : 'expired'">{{ $u->is_active ? 'Active' : 'Deactivated' }}</x-badge></td>
            <td class="td"><div class="flex justify-end gap-1">@allows('update', 'users')<a href="{{ route('users.edit', $u) }}" class="btn btn-light btn-sm">Edit</a>@endallows @if ($u->is_active && $u->id !== auth()->id())@allows('delete', 'users')<form method="POST" action="{{ route('users.destroy', $u) }}" onsubmit="return confirm('Deactivate this user?')">@csrf @method('DELETE')<button class="btn btn-light btn-sm">Deactivate</button></form>@endallows @endif</div></td></tr>
    @endforeach
    </tbody></table></div>
@endsection
