@extends('layouts.guest')
@section('title', 'First-run setup')
@section('content')
<form method="POST" action="{{ route('setup.store') }}" class="space-y-4">
    @csrf
    <h2 class="text-lg font-bold">Welcome — set up your workspace</h2>
    <p class="text-sm text-slate-600">Create your organisation, first site and administrator account.</p>
    <x-field name="org_name" label="Organisation name" required />
    <x-field name="site_name" label="First site / plant name" required />
    <x-field name="name" label="Your name" required />
    <x-field name="email" label="Email" type="email" required />
    <x-field name="password" label="Password (min 10 chars, letters + numbers)" type="password" required />
    <x-field name="password_confirmation" label="Confirm password" type="password" required />
    <button class="btn btn-primary w-full">Create workspace</button>
</form>
@endsection
