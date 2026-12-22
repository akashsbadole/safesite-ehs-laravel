<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /** Abort with 403 unless the signed-in user may perform $action on $module. */
    protected function allow(string $action, string $module): void
    {
        abort_unless(auth()->user()?->allows($action, $module), 403, 'You do not have permission to do that.');
    }
}
