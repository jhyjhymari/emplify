<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmployeePortalController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\AdminDashboardController;

Route::get('/', fn() => view('home'))->name('home');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['check.perm'])->group(function () {
    Route::get('/employee/portal', [EmployeePortalController::class, 'index'])->name('employee.portal');
    Route::post('/employee/time-in', [AttendanceController::class, 'timeIn'])->name('attendance.in');
    Route::post('/employee/time-out', [AttendanceController::class, 'timeOut'])->name('attendance.out');
    Route::post('/employee/leave', [LeaveController::class, 'store'])->name('leave.store');

    Route::get('/admin/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

    // IT Head: Employee CRUD & Password Management
    Route::post('/admin/employees', [AdminDashboardController::class, 'storeEmployee'])
        ->middleware('check.perm:manage_departments')->name('admin.emp.store');
    Route::post('/admin/employees/{employeeId}', [AdminDashboardController::class, 'updateEmployee'])
        ->middleware('check.perm:manage_departments')->name('admin.emp.update');
    Route::post('/admin/employees-password', [AdminDashboardController::class, 'updateEmployeePassword'])
        ->middleware('check.perm:manage_permissions')->name('admin.emp.password');

    Route::post('/admin/departments', [AdminDashboardController::class, 'storeDepartment'])
        ->middleware('check.perm:manage_departments')->name('admin.dept.store');

    Route::post('/admin/permissions', [AdminDashboardController::class, 'updatePermissions'])
        ->middleware('check.perm:manage_permissions')->name('admin.perms.update');

    Route::post('/admin/leave/{leaveCode}', [LeaveController::class, 'updateStatus'])
        ->middleware('check.perm:approve_leave')->name('admin.leave.status');

    Route::post('/admin/payroll', [AdminDashboardController::class, 'storePayroll'])
        ->middleware('check.perm:view_payroll')->name('admin.payroll.store');
});