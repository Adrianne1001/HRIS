<?php

use App\Http\Controllers\AttendanceRecordController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeLoanController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\LeaveBalanceController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\LeaveTypeController;
use App\Http\Controllers\PayrollPeriodController;
use App\Http\Controllers\PayslipController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserRoleController;
use App\Http\Controllers\WorkScheduleController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Employee routes (HR/Admin)
    Route::resource('employees', EmployeeController::class)->middleware('can:employees.manage');

    // Work Schedule routes (HR/Admin)
    Route::post('work-schedules/{workSchedule}/set-default', [WorkScheduleController::class, 'setDefault'])->name('work-schedules.set-default')->middleware('can:work-schedules.manage');
    Route::resource('work-schedules', WorkScheduleController::class)->middleware('can:work-schedules.manage');

    // Attendance calendar (HR/Admin — all employees)
    Route::get('attendance/calendar', [AttendanceRecordController::class, 'calendar'])->name('attendance.calendar')->middleware('can:attendance.manage');

    // Attendance / DTR routes (self-service)
    Route::middleware('can:attendance.view')->group(function () {
        Route::get('attendance/dtr', [AttendanceRecordController::class, 'dtr'])->name('attendance.dtr');
        Route::post('attendance/time-in', [AttendanceRecordController::class, 'timeIn'])->name('attendance.time-in');
        Route::post('attendance/time-out', [AttendanceRecordController::class, 'timeOut'])->name('attendance.time-out');
        Route::get('attendance', [AttendanceRecordController::class, 'index'])->name('attendance.index');
        Route::get('attendance/{attendanceRecord}', [AttendanceRecordController::class, 'show'])->name('attendance.show');
    });

    // Leave Types (HR/Admin)
    Route::resource('leave-types', LeaveTypeController::class)->middleware('can:leave-types.manage');

    // Leave approval actions (HR/Admin)
    Route::middleware('can:leave.approve')->group(function () {
        Route::post('leave-requests/{leaveRequest}/approve', [LeaveRequestController::class, 'approve'])
            ->name('leave-requests.approve');
        Route::post('leave-requests/{leaveRequest}/reject', [LeaveRequestController::class, 'reject'])
            ->name('leave-requests.reject');
    });

    // Leave requests + own balance (self-service)
    Route::middleware('can:leave.request')->group(function () {
        Route::post('leave-requests/{leaveRequest}/cancel', [LeaveRequestController::class, 'cancel'])
            ->name('leave-requests.cancel');
        Route::resource('leave-requests', LeaveRequestController::class)->except(['edit', 'update', 'destroy']);
        Route::get('leave-balances', [LeaveBalanceController::class, 'index'])->name('leave-balances.index');
    });

    // Leave balance administration (HR/Admin)
    Route::middleware('can:leave-balances.manage')->group(function () {
        Route::get('leave-balances/manage', [LeaveBalanceController::class, 'manage'])->name('leave-balances.manage');
        Route::post('leave-balances/allocate', [LeaveBalanceController::class, 'allocate'])->name('leave-balances.allocate');
    });

    // Payroll Management (HR/Admin)
    Route::middleware('can:payroll.manage')->group(function () {
        Route::post('payroll/{payrollPeriod}/process', [PayrollPeriodController::class, 'process'])
            ->name('payroll.process');
        Route::post('payroll/{payrollPeriod}/complete', [PayrollPeriodController::class, 'complete'])
            ->name('payroll.complete');
        Route::resource('payroll', PayrollPeriodController::class)->except(['edit', 'update'])->parameters(['payroll' => 'payrollPeriod']);
    });

    // Payslips (employee self-service)
    Route::middleware('can:payslips.view')->group(function () {
        Route::get('payslips', [PayslipController::class, 'index'])->name('payslips.index');
        Route::get('payslips/{payrollRecord}', [PayslipController::class, 'show'])->name('payslips.show');
    });

    // Employee Loans (HR/Admin)
    Route::resource('employee-loans', EmployeeLoanController::class)->middleware('can:loans.manage');

    // Holidays (HR/Admin)
    Route::resource('holidays', HolidayController::class)->except(['show'])->middleware('can:holidays.manage');

    // Access control (Admin only)
    Route::resource('roles', RoleController::class)->middleware('can:roles.manage');
    Route::resource('permissions', PermissionController::class)->middleware('can:permissions.manage');
    Route::get('user-roles', [UserRoleController::class, 'index'])->name('user-roles.index')->middleware('can:users.manage');
    Route::get('user-roles/{user}/edit', [UserRoleController::class, 'edit'])->name('user-roles.edit')->middleware('can:users.manage');
    Route::put('user-roles/{user}', [UserRoleController::class, 'update'])->name('user-roles.update')->middleware('can:users.manage');
});

require __DIR__.'/auth.php';
