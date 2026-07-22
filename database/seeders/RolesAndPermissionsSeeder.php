<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Canonical permission list, grouped by module.
     * Admins are super-users (Gate::before bypass) but are still
     * granted every permission explicitly so the mapping is complete.
     *
     * @var array<string, string>
     */
    public const PERMISSIONS = [
        // Employees
        'employees.manage' => 'Create, edit and delete employee records',
        // Work schedules
        'work-schedules.manage' => 'Manage work schedules / shifts',
        // Attendance
        'attendance.view' => 'View own attendance / daily time record',
        'attendance.manage' => 'View the attendance calendar for all employees',
        // Leave
        'leave.request' => 'File and view own leave requests',
        'leave.approve' => 'Approve or reject leave requests',
        'leave-types.manage' => 'Manage leave types',
        'leave-balances.manage' => 'Allocate and manage leave balances',
        // Payroll
        'payroll.manage' => 'Create and process payroll periods',
        'payslips.view' => 'View own payslips',
        // Loans
        'loans.manage' => 'Manage employee loans',
        // Holidays
        'holidays.manage' => 'Manage the holiday calendar',
        // Access control (admin only)
        'roles.manage' => 'Manage roles',
        'permissions.manage' => 'Manage permissions',
        'users.manage' => 'Assign roles to users',
    ];

    /** Permissions granted to the Employee (self-service) role. */
    public const EMPLOYEE_PERMISSIONS = [
        'attendance.view',
        'leave.request',
        'payslips.view',
    ];

    /** Access-control permissions reserved for Admin only. */
    public const ADMIN_ONLY_PERMISSIONS = [
        'roles.manage',
        'permissions.manage',
        'users.manage',
    ];

    public function run(): void
    {
        // Reset cached roles/permissions before seeding.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name => $description) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        // Admin — every permission (also bypasses via Gate::before).
        $admin = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $admin->syncPermissions(array_keys(self::PERMISSIONS));

        // HR — all operational permissions except access control.
        $hr = Role::firstOrCreate(['name' => 'HR', 'guard_name' => 'web']);
        $hr->syncPermissions(array_diff(array_keys(self::PERMISSIONS), self::ADMIN_ONLY_PERMISSIONS));

        // Employee — self-service only.
        $employee = Role::firstOrCreate(['name' => 'Employee', 'guard_name' => 'web']);
        $employee->syncPermissions(self::EMPLOYEE_PERMISSIONS);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
