<?php

namespace App\Providers;

use App\Models\Site;
use Illuminate\Support\Facades\Blade;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        RateLimiter::for('ai', fn ($r) => Limit::perMinute(30)->by('ai|'.($r->user()?->id ?: $r->ip())));
        RateLimiter::for('password-reset', fn ($r) => Limit::perMinute(5)->by('pw|'.$r->ip()));
        RateLimiter::for('api', fn ($r) => Limit::perMinute(60)->by('api|'.($r->bearerToken() ? hash('sha256', $r->bearerToken()) : $r->ip())));
        Password::defaults(fn () => Password::min(10)->letters()->numbers());
        Gate::define('ehs', fn ($user, string $action, string $module) => $user->allows($action, $module));
        Blade::if('allows', fn (string $action, string $module) => (bool) auth()->user()?->allows($action, $module));

        // Computed once per request, shared with the layout and the pages that print the org name / active site.
        View::composer(['layouts.app', 'dashboard.*', 'reports.*'], function ($view) {
            static $data = null;
            $data ??= (function () {
                $u = auth()->user();

                return [
                    'unreadCount' => $u ? $u->unreadNotifications()->count() : 0,
                    'siteList' => $u && ($u->isAdmin() || ! $u->site_id) ? Site::orderBy('name')->get() : collect(),
                    'activeSite' => app()->bound('current_site') ? app('current_site') : null,
                    'orgName' => \App\Models\Setting::get('org_name', 'SafeSite EHS'),
                ];
            })();
            $view->with($data);
        });
    }
}
