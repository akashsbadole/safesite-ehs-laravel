<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Sign in') — SafeSite EHS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css').'?v='.filemtime(public_path('css/app.css')) }}">
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-900 p-4">
<div class="w-full max-w-md">
    <div class="mb-6 text-center text-white">
        <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-500 text-3xl text-slate-900">🛡️</div>
        <h1 class="text-2xl font-extrabold tracking-tight">SafeSite <span class="text-amber-400">EHS</span></h1>
        <p class="text-sm text-slate-400">Environment, Health &amp; Safety management platform</p>
    </div>
    <div class="card p-6">
        @if (session('status'))<p class="mb-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</p>@endif
        @yield('content')
    </div>
</div>
</body>
</html>
