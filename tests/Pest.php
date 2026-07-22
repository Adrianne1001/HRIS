<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->beforeEach(function () {
        // RefreshDatabase resets the schema/data for every test, so roles
        // and permissions must be re-seeded each time. Spatie's permission
        // registrar caches roles/permissions in memory across requests
        // within the same test, so make sure the cache is cleared first.
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    })
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Create a User with the Admin role assigned.
 *
 * Admins bypass every `can:` check via the `Gate::before` hook in
 * AppServiceProvider, so this is the simplest way to reach any
 * RBAC-gated route in a test.
 */
function adminUser(array $attributes = []): \App\Models\User
{
    $user = \App\Models\User::factory()->create($attributes);
    $user->assignRole('Admin');

    return $user;
}

/**
 * Create a User with the HR role assigned (every operational permission
 * except access-control: roles.manage, permissions.manage, users.manage).
 */
function hrUser(array $attributes = []): \App\Models\User
{
    $user = \App\Models\User::factory()->create($attributes);
    $user->assignRole('HR');

    return $user;
}

/**
 * Create a User with the Employee (self-service) role assigned:
 * attendance.view, leave.request, payslips.view only.
 */
function employeeUser(array $attributes = []): \App\Models\User
{
    $user = \App\Models\User::factory()->create($attributes);
    $user->assignRole('Employee');

    return $user;
}
