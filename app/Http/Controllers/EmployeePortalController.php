<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Attendance;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\Payroll;

class EmployeePortalController extends Controller
{
    public function index()
    {
        $empId = session('user.id');
        $today = Carbon::today()->toDateString();

        $todayAttendance = Attendance::where('EmployeeID', $empId)
            ->where('AttendanceDate', $today)
            ->first();

        $attendances = Attendance::where('EmployeeID', $empId)
            ->orderBy('AttendanceDate', 'desc')
            ->get();

        $leaves = LeaveApplication::with('leaveType')
            ->where('EmployeeID', $empId)
            ->orderBy('StartDate', 'desc')
            ->get();

        $payrolls = Payroll::where('EmployeeID', $empId)
            ->orderBy('PayrollID', 'desc')
            ->get();

        $leaveTypes = LeaveType::all();

        return view('employee', compact('todayAttendance', 'attendances', 'leaves', 'payrolls', 'leaveTypes'));
    }
}