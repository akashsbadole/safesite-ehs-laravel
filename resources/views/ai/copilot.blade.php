@extends('layouts.app')
@section('title', 'EHS Copilot')
@section('content')
<x-page-header title="EHS Copilot" subtitle="Ask questions about your live safety data — CAPAs, incidents, training, compliance, equipment, chemicals.">
    <span class="badge {{ $aiOn ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $aiOn ? 'AI connected' : 'Offline mode (rule-based)' }}</span>
    <form method="POST" action="{{ route('ai.copilot.clear') }}">@csrf<button class="btn btn-light btn-sm">Clear chat</button></form>
</x-page-header>
<div class="card flex h-[70vh] flex-col" x-data="copilot()" x-init="scroll()">
    <div id="msgs" class="flex-1 space-y-4 overflow-y-auto p-4">
        <template x-if="!items.length"><div class="text-sm text-slate-500"><p class="mb-2 font-semibold">Try asking:</p>
            <div class="flex flex-wrap gap-2">@foreach (['What are my overdue actions?', 'Which hazards are highest priority today?', 'Who has expired training?', 'Summarise recent incidents', 'Any statutory licences expiring?', 'What is our TRIR and days without LTI?'] as $q)<button type="button" class="btn btn-light btn-sm" @click="send(@js($q))">{{ $q }}</button>@endforeach</div></div></template>
        <template x-for="m in items" :key="m.id"><div :class="m.role === 'user' ? 'flex justify-end' : 'flex justify-start'"><div :class="m.role === 'user' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-900'" class="max-w-[85%] whitespace-pre-line rounded-2xl px-4 py-2 text-sm" x-html="m.html"></div></div></template>
        <p x-show="busy" x-cloak class="text-sm text-slate-500">Thinking…</p>
        <p x-show="err" x-cloak class="rounded-lg bg-red-50 p-2 text-sm text-red-700" x-text="err"></p>
    </div>
    <form class="flex gap-2 border-t border-slate-200 p-3" @submit.prevent="send(text)">
        <input x-model="text" class="input" placeholder="Ask about your site data…" maxlength="1500" required :disabled="busy">
        <button class="btn btn-primary" :disabled="busy">Send</button>
    </form>
</div>
@push('scripts')
<script>
function copilot() {
    const esc = s => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    const md = s => esc(s).replace(/\*\*(.+?)\*\*/g, '<b>$1</b>').replace(/_(.+?)_/g, '<i>$1</i>');
    let n = 0;
    return {
        items: @js(collect($messages)->map(fn ($m, $i) => ['id' => $i, 'role' => $m['role'], 'text' => $m['content']])->values()).map(m => ({ ...m, html: m.role === 'user' ? esc(m.text) : md(m.text) })),
        text: '', busy: false, err: '',
        scroll() { this.$nextTick(() => { const e = document.getElementById('msgs'); e.scrollTop = e.scrollHeight; }); },
        async send(q) {
            q = (q || '').trim(); if (!q || this.busy) return;
            this.err = ''; this.busy = true; this.text = '';
            this.items.push({ id: 'u' + (++n), role: 'user', html: esc(q) }); this.scroll();
            try {
                const r = await fetch('{{ route('ai.copilot.send') }}', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ message: q }) });
                const j = await r.json();
                if (!r.ok) throw new Error(j.error || j.message || 'Request failed');
                this.items.push({ id: 'a' + (++n), role: 'assistant', html: md(j.answer) });
            } catch (e) { this.err = e.message; }
            this.busy = false; this.scroll();
        }
    };
}
</script>
@endpush
@endsection
