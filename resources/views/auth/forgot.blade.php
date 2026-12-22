@extends('layouts.guest')
@section('title', 'Reset password')
@section('content')
<form method="POST" action="{{ route('password.email') }}" class="space-y-4">
    @csrf
    <h2 class="text-lg font-bold">Forgot your password?</h2>
    <x-field name="email" label="Email" type="email" required />
    <button class="btn btn-primary w-full">Email reset link</button>
    <a href="{{ route('login') }}" class="block text-center text-sm text-amber-700 hover:underline">Back to sign in</a>
</form>
@endsection
