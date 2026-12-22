@extends('layouts.guest')
@section('title', 'Create account')
@section('content')
<form method="POST" action="{{ route('register.store') }}" class="space-y-4">
    @csrf
    <h2 class="text-lg font-bold">Create account</h2>
    <x-field name="name" label="Full name" required />
    <x-field name="email" label="Email" type="email" required />
    <x-field name="password" label="Password" type="password" required />
    <x-field name="password_confirmation" label="Confirm password" type="password" required />
    <button class="btn btn-primary w-full">Register</button>
    <a href="{{ route('login') }}" class="block text-center text-sm text-amber-700 hover:underline">Back to sign in</a>
</form>
@endsection
