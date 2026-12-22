<?php

namespace App\Http\Controllers;

use App\Models\Site;
use Illuminate\Http\Request;

class SiteController extends Controller
{
    public function switch(Request $r)
    {
        $u = $r->user();
        abort_unless($u->isAdmin() || ! $u->site_id, 403);
        $id = $r->input('site_id');
        $r->session()->put('site_id', $id && Site::whereKey($id)->exists() ? (int) $id : null);

        return back();
    }
}
