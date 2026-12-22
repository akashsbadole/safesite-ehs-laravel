<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

/** First-run wizard: creates the organisation's first site and administrator. Disabled once any user exists. */
class SetupController extends Controller
{
    public function show()
    {
        abort_if(User::count() > 0, 404);

        return view('auth.setup');
    }

    public function store(Request $request)
    {
        abort_if(User::count() > 0, 404);
        $data = $request->validate([
            'org_name' => 'required|string|max:120', 'site_name' => 'required|string|max:120', 'name' => 'required|string|max:120',
            'email' => 'required|email|max:190', 'password' => ['required', 'confirmed', Password::defaults()],
        ]);
        $site = Site::create(['name' => $data['site_name'], 'code' => 'SITE-01']);
        foreach (['Production Floor', 'Warehouse', 'Loading Dock', 'Utilities'] as $z) {
            Zone::create(['site_id' => $site->id, 'name' => $z]);
        }
        \App\Models\Setting::put('org_name', $data['org_name']);
        $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'], 'role' => 'admin', 'job_title' => 'EHS Administrator']);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', 'Welcome! Your workspace is ready.');
    }
}
