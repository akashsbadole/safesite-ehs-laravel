<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index()
    {
        $this->allow('view', 'users');

        return view('admin.users.index', ['items' => User::with('site')->orderBy('name')->get()]);
    }

    public function create()
    {
        $this->allow('create', 'users');

        return view('admin.users.form', ['item' => null, 'sites' => Site::orderBy('name')->pluck('name', 'id')]);
    }

    private function rules(?User $u): array
    {
        return [
            'name' => 'required|string|max:120', 'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($u?->id)],
            'role' => ['required', Rule::in(array_keys(config('ehs.roles')))], 'site_id' => 'nullable|integer|exists:sites,id', 'job_title' => 'nullable|string|max:120',
            'employee_no' => 'nullable|string|max:40', 'phone' => 'nullable|string|max:40', 'password' => [$u ? 'nullable' : 'required', Password::defaults()],
        ];
    }

    public function store(Request $r)
    {
        $this->allow('create', 'users');
        $d = $r->validate($this->rules(null));
        User::create($d + ['is_active' => true]);

        return redirect()->route('users.index')->with('status', 'User created.');
    }

    public function edit(User $user)
    {
        $this->allow('update', 'users');

        return view('admin.users.form', ['item' => $user, 'sites' => Site::orderBy('name')->pluck('name', 'id')]);
    }

    private function lastAdminGuard(User $u, array $newState): ?string
    {
        $stillAdmin = ($newState['role'] ?? $u->role) === 'admin' && ($newState['is_active'] ?? $u->is_active);
        if ($u->role === 'admin' && $u->is_active && ! $stillAdmin && User::where('role', 'admin')->where('is_active', true)->where('id', '!=', $u->id)->doesntExist()) {
            return 'You cannot remove or deactivate the last active administrator.';
        }

        return null;
    }

    public function update(Request $r, User $user)
    {
        $this->allow('update', 'users');
        $d = $r->validate($this->rules($user));
        $d['is_active'] = $r->boolean('is_active');
        if ($user->id === $r->user()->id) {
            $d['is_active'] = true;
        }
        if ($err = $this->lastAdminGuard($user, $d)) {
            return back()->withInput()->with('error', $err);
        }
        if (empty($d['password'])) {
            unset($d['password']);
        }
        $user->update($d);

        return redirect()->route('users.index')->with('status', 'User updated.');
    }

    public function destroy(Request $r, User $user)
    {
        $this->allow('delete', 'users');
        if ($user->id === $r->user()->id) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }
        if ($err = $this->lastAdminGuard($user, ['is_active' => false])) {
            return back()->with('error', $err);
        }
        $user->update(['is_active' => false]);   // soft-disable keeps history and audit trail intact

        return back()->with('status', 'User deactivated.');
    }
}
