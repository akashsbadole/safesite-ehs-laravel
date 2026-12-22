<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $r)
    {
        [$model, $module] = AttachmentController::resolve($r);
        $this->allow('view', $module);
        $this->allow('create', 'comments');
        $d = $r->validate(['body' => 'required|string|max:2000']);
        $model->comments()->create(['user_id' => auth()->id(), 'body' => $d['body']]);

        return back()->with('status', 'Comment added.');
    }
}
