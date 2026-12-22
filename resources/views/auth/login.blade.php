@extends('layouts.guest')
@section('content')
<form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
    @csrf
    <h2 class="text-lg font-bold">Sign in</h2>
    <x-field name="email" label="Email" type="email" required autofocus autocomplete="username" />
    <x-field name="password" label="Password" type="password" required autocomplete="current-password" />
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" class="h-4 w-4 accent-amber-500"> Keep me signed in</label>
    <button class="btn btn-primary w-full">Sign in</button>
    <div class="flex justify-between text-sm">
        <a href="{{ route('password.request') }}" class="text-amber-700 hover:underline">Forgot password?</a>
        @if (config('ehs.allow_registration'))<a href="{{ route('register') }}" class="text-amber-700 hover:underline">Create account</a>@endif
    </div>
</form>
@endsection
