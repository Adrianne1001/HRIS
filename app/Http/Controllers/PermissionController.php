<?php

namespace App\Http\Controllers;

use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    public function index(Request $request)
    {
        $query = Permission::withCount('roles');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->search.'%');
        }

        $permissions = $query->orderBy('name')->paginate(15)->withQueryString();

        return view('permissions.index', [
            'permissions' => $permissions,
            'corePermissions' => array_keys(RolesAndPermissionsSeeder::PERMISSIONS),
        ]);
    }

    public function create()
    {
        return view('permissions.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:191', 'unique:permissions,name'],
        ]);

        Permission::create(['name' => $validated['name'], 'guard_name' => 'web']);

        return redirect()->route('permissions.index')->with('success', 'Permission created successfully.');
    }

    public function edit(Permission $permission)
    {
        return view('permissions.edit', [
            'permission' => $permission,
            'isCore' => array_key_exists($permission->name, RolesAndPermissionsSeeder::PERMISSIONS),
        ]);
    }

    public function update(Request $request, Permission $permission)
    {
        // Core permissions gate application routes — their names are fixed.
        if (array_key_exists($permission->name, RolesAndPermissionsSeeder::PERMISSIONS)) {
            return back()->with('error', 'Core permissions cannot be renamed.');
        }

        $validated = $request->validate([
            'name' => [
                'required', 'string', 'max:191',
                Rule::unique('permissions', 'name')->ignore($permission->id),
            ],
        ]);

        $permission->update(['name' => $validated['name']]);

        return redirect()->route('permissions.index')->with('success', 'Permission updated successfully.');
    }

    public function destroy(Permission $permission)
    {
        if (array_key_exists($permission->name, RolesAndPermissionsSeeder::PERMISSIONS)) {
            return back()->with('error', 'Core permissions are required by the system and cannot be deleted.');
        }

        $permission->delete();

        return redirect()->route('permissions.index')->with('success', 'Permission deleted successfully.');
    }
}
