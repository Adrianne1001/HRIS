<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Roles & permissions must exist before users are assigned roles.
        $this->call(RolesAndPermissionsSeeder::class);

        // Create admin user
        $admin = User::factory()->create([
            'firstName' => 'Admin',
            'middleName' => '',
            'lastName' => 'User',
            'email' => 'admin@admin.com',
            'password' => Hash::make('admin123!'),
        ]);
        $admin->assignRole('Admin');

        // Create an HR user for testing the HR role.
        $hr = User::factory()->create([
            'firstName' => 'HR',
            'middleName' => '',
            'lastName' => 'Staff',
            'email' => 'hr@hr.com',
            'password' => Hash::make('hr123!'),
        ]);
        $hr->assignRole('HR');

        // Run seeders in order (respecting foreign key dependencies)
        $this->call([
            WorkScheduleSeeder::class,  // Must be first (employees reference work schedules)
            EmployeeSeeder::class,       // Creates users and employees
            LeaveTypeSeeder::class,
            LeaveBalanceSeeder::class,
            AttendanceRecordSeeder::class, // Needs employees with schedules
            DeductionTypeSeeder::class,
            HolidaySeeder::class,
        ]);

        // Every non-admin/HR user (seeded employees) gets the Employee role.
        User::whereDoesntHave('roles')->get()->each(
            fn (User $user) => $user->assignRole('Employee')
        );
    }
}
