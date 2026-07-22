<?php

use App\Enums\LeaveStatus;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

// ---------------------------------------------------------------------
// Seeder
// ---------------------------------------------------------------------

test('seeder creates Admin, HR and Employee roles with expected permissions', function () {
    $admin = Role::where('name', 'Admin')->firstOrFail();
    $hr = Role::where('name', 'HR')->firstOrFail();
    $employee = Role::where('name', 'Employee')->firstOrFail();

    expect($admin->permissions->pluck('name')->sort()->values()->all())
        ->toEqual(collect(array_keys(RolesAndPermissionsSeeder::PERMISSIONS))->sort()->values()->all());

    expect($hr->permissions->pluck('name')->sort()->values()->all())
        ->toEqual(
            collect(array_diff(
                array_keys(RolesAndPermissionsSeeder::PERMISSIONS),
                RolesAndPermissionsSeeder::ADMIN_ONLY_PERMISSIONS
            ))->sort()->values()->all()
        );

    expect($employee->permissions->pluck('name')->sort()->values()->all())
        ->toEqual(collect(RolesAndPermissionsSeeder::EMPLOYEE_PERMISSIONS)->sort()->values()->all());
});

// ---------------------------------------------------------------------
// Route gating by role
// ---------------------------------------------------------------------

test('employee role is denied HR routes but allowed self-service routes', function () {
    // payslips.index requires an Employee record for the acting user, so
    // build the self-service user via an Employee factory rather than a
    // bare employeeUser() (which has the role but no Employee record).
    $employee = Employee::factory()->create();
    $employee->user->assignRole('Employee');
    $user = $employee->user;

    $this->actingAs($user)->get('/employees')->assertForbidden();
    $this->actingAs($user)->get('/payroll')->assertForbidden();
    $this->actingAs($user)->get('/employee-loans')->assertForbidden();

    $this->actingAs($user)->get('/leave-requests')->assertOk();
    $this->actingAs($user)->get('/payslips')->assertOk();
});

test('HR role can access HR routes but is denied access-control routes', function () {
    $user = hrUser();

    $this->actingAs($user)->get('/employees')->assertOk();
    $this->actingAs($user)->get('/payroll')->assertOk();
    $this->actingAs($user)->get('/employee-loans')->assertOk();

    $this->actingAs($user)->get('/roles')->assertForbidden();
    $this->actingAs($user)->get('/permissions')->assertForbidden();
    $this->actingAs($user)->get('/user-roles')->assertForbidden();
});

test('Admin role can access access-control routes', function () {
    $user = adminUser();

    $this->actingAs($user)->get('/roles')->assertOk();
    $this->actingAs($user)->get('/permissions')->assertOk();
    $this->actingAs($user)->get('/user-roles')->assertOk();
});

// ---------------------------------------------------------------------
// Self-approval guard
// ---------------------------------------------------------------------

test('a user cannot approve their own pending leave request even with leave.approve permission', function () {
    $employee = Employee::factory()->create();
    // Owner has both self-service (Employee) and approver (HR) capability.
    $employee->user->assignRole(['Employee', 'HR']);

    $leaveRequest = LeaveRequest::factory()->create([
        'employeeID' => $employee->employeeID,
        'status' => LeaveStatus::PENDING,
    ]);

    $response = $this->actingAs($employee->user)->post(route('leave-requests.approve', $leaveRequest));

    $response->assertRedirect(route('leave-requests.show', $leaveRequest));
    $response->assertSessionHas('error');

    expect($leaveRequest->fresh()->status)->toBe(LeaveStatus::PENDING);
});

// ---------------------------------------------------------------------
// Role CRUD
// ---------------------------------------------------------------------

test('admin can create a role with permissions', function () {
    $admin = adminUser();

    $response = $this->actingAs($admin)->post(route('roles.store'), [
        'name' => 'Payroll Officer',
        'permissions' => ['payroll.manage', 'payslips.view'],
    ]);

    $response->assertRedirect(route('roles.index'));
    $this->assertDatabaseHas('roles', ['name' => 'Payroll Officer']);

    $role = Role::where('name', 'Payroll Officer')->firstOrFail();
    expect($role->permissions->pluck('name')->sort()->values()->all())
        ->toEqual(['payroll.manage', 'payslips.view']);
});

test('a protected role cannot be deleted', function () {
    $admin = adminUser();
    $hrRole = Role::where('name', 'HR')->firstOrFail();

    $response = $this->actingAs($admin)->delete(route('roles.destroy', $hrRole));

    $response->assertSessionHas('error');
    $this->assertDatabaseHas('roles', ['id' => $hrRole->id]);
});

// ---------------------------------------------------------------------
// Permission CRUD
// ---------------------------------------------------------------------

test('admin can create a custom permission', function () {
    $admin = adminUser();

    $response = $this->actingAs($admin)->post(route('permissions.store'), [
        'name' => 'reports.view',
    ]);

    $response->assertRedirect(route('permissions.index'));
    $this->assertDatabaseHas('permissions', ['name' => 'reports.view']);
});

test('a core permission cannot be deleted', function () {
    $admin = adminUser();
    $permission = Permission::where('name', 'payroll.manage')->firstOrFail();

    $response = $this->actingAs($admin)->delete(route('permissions.destroy', $permission));

    $response->assertSessionHas('error');
    $this->assertDatabaseHas('permissions', ['id' => $permission->id]);
});

// ---------------------------------------------------------------------
// User-role assignment
// ---------------------------------------------------------------------

test('admin can update a users roles via user-roles.update', function () {
    $admin = adminUser();
    $target = User::factory()->create();

    $response = $this->actingAs($admin)->put(route('user-roles.update', $target), [
        'roles' => ['HR'],
    ]);

    $response->assertRedirect(route('user-roles.index'));
    expect($target->fresh()->hasRole('HR'))->toBeTrue();
});

test('removing the last remaining Admin is blocked', function () {
    $admin = adminUser();

    $response = $this->actingAs($admin)->put(route('user-roles.update', $admin), [
        'roles' => [],
    ]);

    $response->assertSessionHas('error');
    expect($admin->fresh()->hasRole('Admin'))->toBeTrue();
});

// ---------------------------------------------------------------------
// Registration
// ---------------------------------------------------------------------

test('registration assigns the Employee role to new users', function () {
    $this->post('/register', [
        'firstName' => 'New',
        'lastName' => 'Hire',
        'email' => 'newhire@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $user = User::where('email', 'newhire@example.com')->firstOrFail();

    expect($user->hasRole('Employee'))->toBeTrue();
});
