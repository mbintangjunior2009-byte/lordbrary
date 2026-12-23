<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Display a paginated, searchable list of users.
     */
    public function index(Request $request): Response
    {
        $search = (string) $request->query('search', '');

        $users = User::query()
            ->where(function ($query) use ($search) {
                if ($search !== '') {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                }
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('users/Index', [
            'users' => $users,
            'filters' => ['search' => $search],
        ]);
    }

    /**
     * Show the form for creating a user.
     */
    public function create(): Response
    {
        return Inertia::render('users/Create');
    }

    /**
     * Store a newly created user.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(User::ROLES)],
            'password' => ['required', Rules\Password::defaults()],
        ]);

        User::create($validated + ['email_verified_at' => now()]);

        return to_route('users.index')->with('success', 'User berhasil dibuat.');
    }

    /**
     * Show the form for editing a user.
     */
    public function edit(User $user): Response
    {
        return Inertia::render('users/Edit', [
            'user' => $user,
        ]);
    }

    /**
     * Update the given user.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(User::ROLES)],
            'password' => ['nullable', Rules\Password::defaults()],
        ]);

        if (isset($validated['password']) && $validated['password'] !== '') {
            $user->password = $validated['password'];
        }
        unset($validated['password']);

        // An admin may not change their own role, and the last admin may not
        // be demoted so the application always keeps at least one admin.
        if ($user->id === $request->user()->id && $validated['role'] !== $user->role) {
            return back()->withErrors(['role' => 'Anda tidak dapat mengubah role akun Anda sendiri.']);
        }

        $user->update($validated);

        return to_route('users.index')->with('success', 'User berhasil diperbarui.');
    }

    /**
     * Remove the given user.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['name' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        $user->delete();

        return to_route('users.index')->with('success', 'User berhasil dihapus.');
    }
}
