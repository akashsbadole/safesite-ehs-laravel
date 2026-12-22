<?php

namespace App\Models\Concerns;

use App\Models\Site;
use Illuminate\Database\Eloquent\Builder;

trait BelongsToSite
{
    protected static function bootBelongsToSite(): void
    {
        static::addGlobalScope('site', function (Builder $q) {
            $sid = app()->bound('current_site') ? app('current_site') : null;
            if ($sid) {
                $q->where($q->getModel()->getTable().'.site_id', $sid);
            }
        });
        static::creating(function ($m) {
            if (! $m->site_id) {
                $sid = app()->bound('current_site') ? app('current_site') : null;
                $m->site_id = $sid ?: Site::query()->orderBy('id')->value('id');
            }
        });
    }
}
