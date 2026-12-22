@php $mod = $module ?? 'view'; @endphp
<div class="card p-4">
    <h3 class="mb-3 font-bold">Attachments &amp; evidence</h3>
    @forelse ($model->attachments as $a)
        <div class="mb-2 flex items-center gap-3 rounded-lg border border-slate-200 p-2 text-sm">
            @if ($a->isImage())<a href="{{ route('attachments.show', $a) }}" target="_blank"><img src="{{ route('attachments.show', $a) }}" alt="" class="h-14 w-20 rounded object-cover"></a>@else<span class="text-2xl">📄</span>@endif
            <div class="min-w-0 flex-1"><a href="{{ route('attachments.show', $a) }}" target="_blank" class="block truncate font-semibold text-amber-700 hover:underline">{{ $a->original_name }}</a><span class="text-xs text-slate-500">{{ $a->caption }} · {{ $a->user?->name }} · {{ $a->created_at->format('d M Y') }} · {{ number_format($a->size / 1024) }} KB</span></div>
            @allows('delete', $module ?? 'attachments')
                <form method="POST" action="{{ route('attachments.destroy', $a) }}" onsubmit="return confirm('Delete this file?')">@csrf @method('DELETE')<button class="btn btn-light btn-sm">✕</button></form>
            @endallows
        </div>
    @empty
        <p class="text-sm text-slate-500">No files yet.</p>
    @endforelse
    @allows('create', $module ?? 'comments')
        <form method="POST" action="{{ route('attachments.store') }}" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-end gap-2">
            @csrf
            <input type="hidden" name="type" value="{{ \App\Http\Controllers\AttachmentController::alias($model) }}"><input type="hidden" name="id" value="{{ $model->id }}">
            <input type="file" name="file" accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt" capture="environment" required class="input !py-1.5 text-xs sm:w-64">
            <input name="caption" placeholder="Caption (optional)" class="input sm:w-48">
            <button class="btn btn-dark btn-sm">Upload</button>
        </form>
        @error('file')<p class="err">{{ $message }}</p>@enderror
    @endallows
</div>
