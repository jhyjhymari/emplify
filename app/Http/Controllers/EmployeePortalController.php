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
        AttendanceController::autoTimeOutIfPastFive();

        $empId = session('user.id');
        $now = Carbon::now('Asia/Manila');
        $today = $now->toDateString();
        $currentTime = $now->format('H:i:s');

        $todayAttendance = Attendance::where('EmployeeID', $empId)
            ->where('AttendanceDate', $today)
            ->first();

        $isWorkingHours = ($currentTime >= '08:00:00' && $currentTime < '17:00:00');
        $isBeforeEight  = ($currentTime < '08:00:00');
        $isAfterFive    = ($currentTime >= '17:00:00');

        $canTimeIn  = $isWorkingHours && !$todayAttendance;
        $canTimeOut = $isWorkingHours && $todayAttendance && !$todayAttendance->TimeOut;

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

        return view('employee', compact(
            'todayAttendance',
            'attendances',
            'leaves',
            'payrolls',
            'leaveTypes',
            'canTimeIn',
            'canTimeOut',
            'isBeforeEight',
            'isAfterFive'
        ));
    }
}