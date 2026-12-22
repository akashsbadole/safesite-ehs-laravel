@extends('layouts.guest')
@section('title', 'Choose a new password')
@section('content')
<form method="POST" action="{{ route('password.update') }}" class="space-y-4">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <h2 class="text-lg font-bold">Choose a new password</h2>
    <x-field name="email" label="Email" type="email" :value="$email" required />
    <x-field name="password" label="New password" type="password" required />
    <x-field name="password_confirmation" label="Confirm password" type="password" required />
    <button class="btn btn-primary w-full">Update password</button>
</form>
@endsection
