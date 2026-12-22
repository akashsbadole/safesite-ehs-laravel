<?php

namespace App\Http\Controllers;

use App\Models\ApiToken;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $r)
    {
        return view('profile.edit', ['user' => $r->user(), 'tokens' => ApiToken::where('user_id', $r->user()->id)->latest()->get()]);
    }

    public function update(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|string|max:120', 'phone' => 'nullable|string|max:40',
            'current_password' => 'nullable|required_with:password|current_password', 'password' => ['nullable', 'confirmed', Password::defaults()],
        ]);
        $u = $r->user();
        $u->name = $d['name'];
        $u->phone = $d['phone'] ?? null;
        if (! empty($d['password'])) {
            $u->password = $d['password'];
        }
        $u->save();

        return back()->with('status', 'Profile updated.');
    }

    public function tokenStore(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:80']);
        $plain = 'ehs_'.Str::random(40);
        ApiToken::create(['user_id' => $r->user()->id, 'name' => $d['name'], 'token_hash' => hash('sha256', $plain)]);

        return back()->with('status', 'Token created. Copy it now — it will not be shown again: '.$plain);
    }

    public function tokenDestroy(Request $r, ApiToken $token)
    {
        abort_unless($token->user_id === $r->user()->id, 403);
        $token->delete();

        return back()->with('status', 'Token revoked.');
    }
}
