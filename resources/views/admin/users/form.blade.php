@extends('layouts.app')
@section('title', $item ? 'Edit user' : 'New user')
@section('content')
<x-page-header :title="$item ? 'Edit '.$item->name : 'New user'"><a href="{{ route('users.index') }}" class="btn btn-light">Cancel</a></x-page-header>
<form method="POST" action="{{ $item ? route('users.update', $item) : route('users.store') }}" class="card grid gap-4 p-5 md:grid-cols-2">
    @csrf @if ($item) @method('PUT') @endif
    <x-field name="name" label="Full name" :value="$item?->name" required />
    <x-field name="email" label="Email" type="email" :value="$item?->email" required />
    <x-field name="role" label="Role" type="select" :options="config('ehs.roles')" :value="$item?->role ?? 'worker'" :blank="false" required />
    <x-field name="site_id" label="Site (blank = all sites)" type="select" :options="$sites" :value="$item?->site_id" />
    <x-field name="job_title" label="Job title" :value="$item?->job_title" />
    <x-field name="employee_no" label="Employee no." :value="$item?->employee_no" />
    <x-field name="phone" label="Phone" :value="$item?->phone" />
    <x-field name="password" :label="$item ? 'New password (leave blank to keep)' : 'Password'" type="password" :required="! $item" hint="Minimum 10 characters, letters and numbers." />
    @if ($item)<x-field name="is_active" label="Account active" type="bool" :value="$item->is_active" />@endif
    <div class="md:col-span-2"><button class="btn btn-primary">{{ $item ? 'Save user' : 'Create user' }}</button></div>
</form>
@endsection
