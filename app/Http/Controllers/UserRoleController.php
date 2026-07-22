<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class UserRoleController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with('roles');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('firstName', 'like', "%{$search}%")
                    ->orWhere('lastName', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->whereHas('roles', fn ($q) => $q->where('name', $request->role));
        }

        $users = $query->orderBy('firstName')->paginate(10)->withQueryString();

        return view('user-roles.index', [
            'users' => $users,
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    public function edit(User $user)
    {
        return view('user-roles.edit', [
            'user' => $user,
            'roles' => Role::orderBy('name')->get(),
            'assigned' => $user->roles->pluck('name')->all(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'roles' => ['array'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        // Guard against an admin removing the last Admin (locking everyone out).
        $wasAdmin = $user->hasRole('Admin');
        $willBeAdmin = in_array('Admin', $validated['roles'] ?? [], true);

        if ($wasAdmin && ! $willBeAdmin && User::role('Admin')->count() <= 1) {
            return back()->with('error', 'You cannot remove the last remaining Admin.');
        }

        $user->syncRoles($validated['roles'] ?? []);

        return redirect()->route('user-roles.index')->with('success', 'User roles updated successfully.');
    }
}
