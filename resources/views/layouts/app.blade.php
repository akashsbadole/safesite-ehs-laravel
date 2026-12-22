<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ $orgName }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css').'?v='.filemtime(public_path('css/app.css')) }}">
    <script defer src="{{ asset('js/alpine.min.js').'?v='.filemtime(public_path('js/alpine.min.js')) }}"></script>
</head>
@php
    $groups = [
        'Overview' => [['🏠', 'Dashboard', route('dashboard'), 'dashboard', 'view', 'dashboard']],
        'Operate' => [
            ['🚨', 'Incidents', route('incidents.index'), 'incidents*', 'view', 'incidents'],
            ['👁️', 'Observations', route('registry.index', 'observations'), 'r/observations*', 'view', 'observations'],
            ['✅', 'Inspections & Audits', route('inspections.index'), 'inspections*', 'view', 'inspections'],
            ['📅', 'Inspection Schedules', route('schedules.index'), 'schedules*', 'view', 'inspections'],
            ['🔑', 'Permit-to-Work', route('permits.index'), 'permits*', 'view', 'permits'],
            ['🛠️', 'CAPA Actions', route('capas.index'), 'capas*', 'view', 'capas'],
        ],
        'Risk & Assets' => [
            ['⚠️', 'Risk Assessments', route('risk.index'), 'risk*', 'view', 'risk'],
            ['🧪', 'Chemicals & SDS', route('registry.index', 'chemicals'), 'r/chemicals*', 'view', 'chemicals'],
            ['🧯', 'Equipment & PPE', route('registry.index', 'equipment'), 'r/equipment*', 'view', 'equipment'],
        ],
        'People' => [
            ['🎓', 'Training Matrix', route('training.index'), 'training*', 'view', 'training'],
            ['🗣️', 'Toolbox Talks', route('talks.index'), 'talks*', 'view', 'training'],
            ['👷', 'Contractors', route('registry.index', 'contractors'), 'r/contractors*', 'view', 'contractors'],
        ],
        'Compliance' => [
            ['📜', 'Compliance Register', route('registry.index', 'compliance'), 'r/compliance*', 'view', 'compliance'],
            ['🚒', 'Emergency Drills', route('registry.index', 'drills'), 'r/drills*', 'view', 'emergency'],
            ['☎️', 'Contacts & Muster', route('registry.index', 'contacts'), 'r/contacts*', 'view', 'emergency'],
        ],
        'AI' => [
            ['📸', 'AI Photo Inspection', route('ai.photo.index'), 'ai/photo*', 'view', 'ai'],
            ['🤖', 'EHS Copilot', route('ai.copilot'), 'ai/copilot*', 'ai', 'copilot'],
            ['✨', 'AI Tools', route('ai.tools'), 'ai/tools*', 'ai', 'ai'],
        ],
        'Insights' => [['📊', 'Reports & KPIs', route('reports.index'), 'reports*', 'view', 'reports']],
        'Admin' => [
            ['👥', 'Users', route('users.index'), 'admin/users*', 'view', 'users'],
            ['🏭', 'Sites & Zones', route('registry.index', 'sites'), 'r/sites*', 'view', 'sites'],
            ['⏱️', 'Hours Worked', route('registry.index', 'work-hours'), 'r/work-hours*', 'view', 'workhours'],
            ['📋', 'Checklist Templates', route('templates.index'), 'templates*', 'view', 'inspections'],
            ['🔍', 'Audit Log', route('audit.index'), 'admin/audit*', 'view', 'audit'],
            ['⚙️', 'Settings', route('settings.edit'), 'admin/settings*', 'view', 'settings'],
        ],
    ];
@endphp
<body x-data="{ nav: false }">
<div class="flex min-h-screen">
    <div x-show="nav" x-cloak @click="nav = false" class="no-print fixed inset-0 z-30 bg-black/50 md:hidden"></div>
    <aside class="no-print fixed inset-y-0 left-0 z-40 w-64 shrink-0 overflow-y-auto bg-slate-900 p-3 transition md:sticky md:top-0 md:h-screen md:translate-x-0" :class="nav ? 'translate-x-0' : '-translate-x-full'">
        <a href="{{ route('dashboard') }}" class="mb-4 flex items-center gap-2 px-2 pt-1 text-lg font-extrabold text-white"><span class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-500 text-xl text-slate-900">🛡️</span>{{ \Illuminate\Support\Str::limit($orgName, 18) }}</a>
        @foreach ($groups as $title => $items)
            @php $visible = array_filter($items, fn ($i) => auth()->user()->allows($i[4], $i[5])); @endphp
            @if ($visible)
                <p class="mb-1 mt-4 px-3 text-[11px] font-bold uppercase tracking-widest text-slate-500">{{ $title }}</p>
                @foreach ($visible as [$icon, $label, $url, $match])
                    <a href="{{ $url }}" class="navlink {{ request()->is($match) ? 'navlink-active' : '' }}"><span>{{ $icon }}</span>{{ $label }}</a>
                @endforeach
            @endif
        @endforeach
    </aside>
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="no-print sticky top-0 z-20 flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-2">
            <button class="btn btn-light btn-sm md:hidden" @click="nav = true" aria-label="Menu">☰</button>
            <div class="flex items-center gap-2 min-w-0">
                @if ($siteList->count())
                    <form method="POST" action="{{ route('site.switch') }}" class="flex items-center gap-2">@csrf
                        <select name="site_id" class="input !min-h-[34px] !py-1 text-xs sm:min-h-[44px]" onchange="this.form.submit()" aria-label="Site">
                            <option value="">All sites</option>
                            @foreach ($siteList as $s)<option value="{{ $s->id }}" @selected($activeSite == $s->id)>{{ $s->name }}</option>@endforeach
                        </select>
                    </form>
                @else
                    <span class="text-sm font-semibold text-slate-600">{{ auth()->user()->site?->name }}</span>
                @endif
            </div>
            <div class="ml-auto flex items-center gap-3">
                <a href="{{ route('notifications.index') }}" class="relative btn btn-light btn-sm" title="Notifications">🔔 @if ($unreadCount)<span class="absolute -right-1 -top-1 rounded-full bg-red-600 px-1.5 text-[10px] font-bold text-white">{{ $unreadCount }}</span>@endif</a>
                <div x-data="{ o: false }" class="relative">
                    <button @click="o = !o" class="flex items-center gap-2 text-sm font-semibold"><span class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-900 text-xs text-white">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><span class="hidden sm:block">{{ auth()->user()->name }}</span></button>
                    <div x-show="o" x-cloak @click.outside="o = false" class="card absolute right-0 mt-2 w-52 p-1 text-sm">
                        <p class="px-3 py-2 text-xs text-slate-500">{{ auth()->user()->roleLabel() }}</p>
                        <a href="{{ route('profile.edit') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-100">Profile &amp; API tokens</a>
                        <form method="POST" action="{{ route('logout') }}">@csrf<button class="block w-full rounded-lg px-3 py-2 text-left hover:bg-slate-100">Sign out</button></form>
                    </div>
                </div>
            </div>
        </header>
        <main class="flex-1 p-4 md:p-6">
            @if (session('status'))<div class="no-print mb-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>@endif
            @if (session('error'))<div class="no-print mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700" role="alert">{{ session('error') }}</div>@endif
            @if ($errors->any() && ! $errors->hasAny(['email', 'password']))<div class="no-print mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700" role="alert">Please fix the highlighted fields.</div>@endif
            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
