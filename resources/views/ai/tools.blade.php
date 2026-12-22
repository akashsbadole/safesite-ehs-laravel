@extends('layouts.app')
@section('title', 'AI Tools')
@section('content')
<x-page-header title="AI Tools" subtitle="Generate safety documents and analysis in seconds. Everything works offline with a built-in library; add an AI key for unlimited topics.">
    <span class="badge {{ $aiOn ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $aiOn ? 'AI connected' : 'Offline mode' }}</span>
</x-page-header>
<div class="grid gap-4 lg:grid-cols-2">
    <form method="POST" action="{{ route('risk.generate') }}" class="card space-y-3 p-5">@csrf
        <h2 class="font-bold">⚠️ Risk assessment / JSA generator</h2>
        <p class="text-sm text-slate-600">Describe a task; get hazards, 5×5 risk ratings, hierarchy-of-controls and permits — saved as a draft you can edit.</p>
        <x-field name="task" label="Task description" type="textarea" :rows="3" required hint="e.g. Welding repair on conveyor frame in the welding bay" />
        <x-field name="zone_id" label="Zone" type="select" :options="$zones" />
        <button class="btn btn-primary">Generate risk assessment</button>
    </form>
    <form method="POST" action="{{ route('talks.generate') }}" class="card space-y-3 p-5">@csrf
        <h2 class="font-bold">🗣️ Toolbox talk generator</h2>
        <p class="text-sm text-slate-600">Key points, discussion questions and a quiz for a 10-minute talk. Uses your recent incidents as context when AI is connected.</p>
        <x-field name="topic" label="Topic" required hint="e.g. Lockout/tagout, working at height, PPE, housekeeping" />
        <button class="btn btn-primary">Generate talk</button>
    </form>
    <div class="card space-y-3 p-5" x-data="{ busy: false, out: null, err: '', offline: false }">
        <h2 class="font-bold">📈 AI safety briefing</h2>
        <p class="text-sm text-slate-600">Executive summary of current KPIs with prioritised actions.</p>
        <button class="btn btn-dark" :disabled="busy" @click="busy = true; err = ''; out = null;
            fetch('{{ route('ai.run', 'insights') }}', {method: 'POST', headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content}, body: '{}'})
            .then(r => r.json().then(j => ({ok: r.ok, j}))).then(({ok, j}) => { if (!ok) { err = j.error || 'Failed'; return; } out = j.data; offline = j.offline; }).catch(() => err = 'Request failed').finally(() => busy = false)">Generate briefing</button>
        <p class="text-sm text-red-600" x-show="err" x-text="err"></p>
        <div x-show="out" x-cloak class="space-y-2 text-sm"><p class="font-semibold" x-text="out && out.headline"></p><ol class="list-decimal pl-5"><template x-for="p in (out ? out.priorities : [])"><li x-text="p"></li></template></ol>
            <template x-for="i in (out ? out.insights : [])"><div class="rounded-lg border border-slate-200 p-2"><b x-text="i.title"></b> <span class="text-slate-600" x-text="'— ' + i.detail"></span><div class="text-xs text-slate-500" x-text="'→ ' + i.action"></div></div></template>
            <p class="text-xs text-slate-500" x-show="offline">Offline briefing (no AI key).</p></div>
    </div>
    <div class="card space-y-2 p-5">
        <h2 class="font-bold">More AI assistance</h2>
        <ul class="list-disc space-y-1 pl-5 text-sm text-slate-700">
            <li><a class="text-amber-700 hover:underline" href="{{ route('ai.photo.index') }}">AI photo inspection</a> — analyse a site photo for hazards and create CAPAs.</li>
            <li><b>Root-cause assistant</b> — open any incident and press “AI root-cause analysis”.</li>
            <li><a class="text-amber-700 hover:underline" href="{{ route('registry.create', 'chemicals') }}">Chemical profile</a> — auto-fill hazard classes, PPE, storage and first aid.</li>
            <li><a class="text-amber-700 hover:underline" href="{{ route('ai.copilot') }}">EHS Copilot</a> — chat with your live data.</li>
        </ul>
    </div>
</div>
@endsection
