<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Attendance;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    public static function autoTimeOutIfPastFive(): void
    {
        $now = Carbon::now('Asia/Manila');
        $today = $now->toDateString();

        Attendance::whereNull('TimeOut')
            ->where('AttendanceDate', '<', $today)
            ->update(['TimeOut' => '17:00:00']);

        if ($now->format('H:i:s') >= '17:00:00') {
            Attendance::whereNull('TimeOut')
                ->where('AttendanceDate', $today)
                ->update(['TimeOut' => '17:00:00']);
        }
    }

    public function timeIn()
    {
        self::autoTimeOutIfPastFive();

        $empId = session('user.id');
        $now = Carbon::now('Asia/Manila');
        $today = $now->toDateString();
        $currentTime = $now->format('H:i:s');

        // Working hours check: 8:00 AM to 5:00 PM only
        if ($currentTime < '08:00:00' || $currentTime >= '17:00:00') {
            return back()->withErrors([
                'attendance' => 'Time-In is only available during working hours (8:00 AM – 5:00 PM).'
            ]);
        }

        $existing = Attendance::where('EmployeeID', $empId)
            ->where('AttendanceDate', $today)
            ->first();

        if ($existing) {
            return back()->withErrors([
                'attendance' => 'You have already clocked in today at ' . Carbon::parse($existing->TimeIn)->format('h:i A') . '.'
            ]);
        }

        $status = $currentTime <= '08:15:59' ? 'Present' : 'Late';
        $nextCode = (Attendance::max('AttendanceCode') ?? 100) + 1;

        Attendance::create([
            'AttendanceCode'   => $nextCode,
            'EmployeeID'       => $empId,
            'AttendanceDate'   => $today,
            'TimeIn'           => $currentTime,
            'TimeOut'          => null,
            'AttendanceStatus' => $status,
        ]);

        return back()->with('success', "Time-In recorded ({$status}) at " . $now->format('h:i A') . '.');
    }

    public function timeOut()
    {
        self::autoTimeOutIfPastFive();

        $empId = session('user.id');
        $now = Carbon::now('Asia/Manila');
        $today = $now->toDateString();
        $currentTime = $now->format('H:i:s');

        if ($currentTime < '08:00:00' || $currentTime >= '17:00:00') {
            return back()->withErrors([
                'attendance' => 'Manual Time-Out is only available during working hours (8:00 AM – 5:00 PM). Automatic Time-Out applies at 5:00 PM.'
            ]);
        }

        $attendance = Attendance::where('EmployeeID', $empId)
            ->where('AttendanceDate', $today)
            ->first();

        if (!$attendance) {
            return back()->withErrors([
                'attendance' => 'You must Time In first before recording a Time Out.'
            ]);
        }

        if ($attendance->TimeOut !== null) {
            return back()->withErrors([
                'attendance' => 'You have already clocked out today at ' . Carbon::parse($attendance->TimeOut)->format('h:i A') . '.'
            ]);
        }

        $attendance->update([
            'TimeOut'          => $currentTime,
            'AttendanceStatus' => 'Early Out',
        ]);

        return back()->with('success', 'Early Out recorded at ' . $now->format('h:i A') . '. Status updated to Early Out.');
    }
}