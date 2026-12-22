<div class="card p-4">
    <h3 class="mb-3 font-bold">Discussion</h3>
    @forelse ($model->comments as $c)
        <div class="mb-3 text-sm"><p class="text-xs text-slate-500"><b class="text-slate-700">{{ $c->user?->name }}</b> · {{ $c->created_at->diffForHumans() }}</p><p class="whitespace-pre-line">{{ $c->body }}</p></div>
    @empty
        <p class="mb-3 text-sm text-slate-500">No comments yet.</p>
    @endforelse
    @allows('create', 'comments')
        <form method="POST" action="{{ route('comments.store') }}" class="flex gap-2">@csrf
            <input type="hidden" name="type" value="{{ \App\Http\Controllers\AttachmentController::alias($model) }}"><input type="hidden" name="id" value="{{ $model->id }}">
            <input name="body" class="input" placeholder="Add a comment…" required maxlength="2000"><button class="btn btn-dark btn-sm">Post</button>
        </form>
    @endallows
</div>
