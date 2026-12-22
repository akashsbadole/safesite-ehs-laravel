<?php

namespace App\Http\Middleware;

use App\Models\Site;
use Closure;
use Illuminate\Http\Request;

class SetCurrentSite
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if ($u) {
            if (! $u->is_active) {
                auth()->logout();
                $request->session()->invalidate();

                return redirect()->route('login')->withErrors(['email' => 'This account has been deactivated.']);
            }
            $sid = $u->site_id && ! $u->isAdmin() ? $u->site_id : session('site_id');
            if ($sid && ! Site::withoutGlobalScopes()->whereKey($sid)->exists()) {
                $sid = null;
            }
            app()->instance('current_site', $sid ? (int) $sid : null);
        }

        return $next($request);
    }
}
