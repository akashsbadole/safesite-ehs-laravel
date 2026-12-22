<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function show()
    {
        abort_unless(config('ehs.allow_registration'), 404);

        return view('auth.register');
    }

    public function store(Request $request)
    {
        abort_unless(config('ehs.allow_registration'), 404);
        $data = $request->validate([
            'name' => 'required|string|max:120', 'email' => 'required|email|max:190|unique:users,email', 'password' => ['required', 'confirmed', Password::defaults()],
        ]);
        $user = User::create($data + ['role' => 'worker', 'site_id' => Site::orderBy('id')->value('id')]);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
