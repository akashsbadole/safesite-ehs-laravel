<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $r)
    {
        $this->allow('view', 'audit');
        $q = AuditLog::with('user')->latest();
        foreach (['user_id', 'action'] as $f) {
            if ($r->filled($f)) {
                $q->where($f, $r->query($f));
            }
        }
        if ($r->filled('type')) {
            $q->where('auditable_type', 'like', '%\\'.$r->query('type'));
        }

        return view('admin.audit', ['items' => $q->paginate(40)->withQueryString(), 'users' => User::orderBy('name')->pluck('name', 'id')]);
    }
}
