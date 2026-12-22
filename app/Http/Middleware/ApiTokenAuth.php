<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ApiTokenAuth
{
    public function handle(Request $request, Closure $next)
    {
        $plain = $request->bearerToken();
        $token = $plain ? ApiToken::where('token_hash', hash('sha256', $plain))->first() : null;
        $user = $token?->user;
        if (! $user || ! $user->is_active) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }
        $token->forceFill(['last_used_at' => now()])->save();
        Auth::setUser($user);
        $sid = $user->site_id && ! $user->isAdmin() ? $user->site_id : null;
        app()->instance('current_site', $sid);

        return $next($request);
    }
}
