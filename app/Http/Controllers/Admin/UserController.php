<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::query()
            ->withCount('activities')
            ->withSum('territories', 'area')
            ->when($request->search, fn ($q, $s) => $q->where(
                fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")
            ))
            ->when($request->role, fn ($q, $r) => $q->where('role', $r))
            ->when($request->status === 'banned', fn ($q) => $q->whereNotNull('banned_at'))
            ->when($request->status === 'active', fn ($q) => $q->whereNull('banned_at'))
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn ($u) => [
                'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role,
                'color' => $u->color, 'banned_at' => $u->banned_at, 'created_at' => $u->created_at,
                'activities_count' => $u->activities_count,
                'area' => (float) $u->territories_sum_area,
            ]);

        return Inertia::render('Users/Index', [
            'users' => $users,
            'filters' => $request->only('search', 'role', 'status'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(['user', 'admin'])],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        User::create($data);

        return back()->with('success', 'User created.');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', Rule::in(['user', 'admin'])],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        // Admins may not edit another admin's account (email, password, role).
        // Same rule as ban() and destroy(), so one admin cannot take over another.
        if ($user->role === 'admin' && $user->id !== $request->user()->id) {
            return back()->with('error', 'You cannot edit another admin account.');
        }

        if ($user->id === $request->user()->id && $data['role'] !== 'admin') {
            return back()->with('error', 'You cannot remove your own admin role.');
        }

        if (blank($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return back()->with('success', 'User updated.');
    }

    public function ban(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot ban your own account.');
        }

        if ($user->role === 'admin') {
            return back()->with('error', 'You cannot ban another admin.');
        }

        $user->update(['banned_at' => $user->banned_at ? null : now()]);

        return back()->with('success', $user->banned_at ? 'User banned.' : 'User reinstated.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($user->role === 'admin') {
            return back()->with('error', 'You cannot delete another admin.');
        }

        $user->delete();

        return back()->with('success', 'User deleted.');
    }
}
