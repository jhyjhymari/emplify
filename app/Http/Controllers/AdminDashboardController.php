<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Employee;
use App\Models\Department;
use App\Models\Position;
use App\Models\Attendance;
use App\Models\LeaveApplication;
use App\Models\Payroll;

class AdminDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = session('user');

        if (empty($user['is_head'])) {
            abort(403, 'Access Denied: The Admin Dashboard is for Department Heads Only.');
        }

        $deptCode = $user['dept_code'];
        $isItHead = ($deptCode === 'DPT02');
        $search = $request->query('search');
        $deptFilter = $request->query('dept_filter');

        // 1. Employee Directory
        $employees = Employee::with(['department', 'position'])
            ->when(!$isItHead, fn($q) => $q->where('DeptCode', $deptCode))
            ->when($isItHead && $deptFilter, fn($q) => $q->where('DeptCode', $deptFilter))
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('EmployeeID', 'like', "%{$search}%")
                      ->orWhere('FirstName', 'like', "%{$search}%")
                      ->orWhere('LastName', 'like', "%{$search}%");
                });
            })
            ->orderBy('EmployeeID')
            ->get();

        $allEmployees = Employee::orderBy('EmployeeID')->get();

        // 2. Attendance Logs: HR Head (DPT01) sees ALL depts; others see only their dept
        $attendances = Attendance::with('employee')
            ->when($deptCode !== 'DPT01', function ($q) use ($deptCode) {
                $q->whereHas('employee', fn($emp) => $emp->where('DeptCode', $deptCode));
            })
            ->orderBy('AttendanceDate', 'desc')
            ->get();

        // 3. Leave Applications: HR Head (DPT01) sees ALL depts; others see only their dept
        $leaves = LeaveApplication::with(['employee', 'leaveType'])
            ->when($deptCode !== 'DPT01', function ($q) use ($deptCode) {
                $q->whereHas('employee', fn($emp) => $emp->where('DeptCode', $deptCode));
            })
            ->orderBy('StartDate', 'desc')
            ->get();

        // 4. Finance Head (DPT03): kita ang ALL Payrolls, Salaries, at Itemized Deductions ng ALL depts
        $payrolls = Payroll::with('employee')
            ->when($deptCode !== 'DPT03', function ($q) use ($deptCode) {
                $q->whereHas('employee', fn($emp) => $emp->where('DeptCode', $deptCode));
            })
            ->orderBy('PayrollID', 'desc')
            ->get();

        $salaries = DB::table('employee_salary_t')
            ->join('employee_t', 'employee_salary_t.EmployeedID', '=', 'employee_t.EmployeeID')
            ->join('department_t', 'employee_t.DeptCode', '=', 'department_t.DeptCode')
            ->select(
                'employee_salary_t.*',
                'employee_t.FirstName',
                'employee_t.LastName',
                'department_t.DeptName'
            )
            ->when($deptCode !== 'DPT03', fn($q) => $q->where('employee_t.DeptCode', $deptCode))
            ->get();

        $payrollItems = DB::table('payroll_item_t')
            ->join('payroll_t', 'payroll_item_t.PayrollID', '=', 'payroll_t.PayrollID')
            ->join('payroll_component_t', 'payroll_item_t.ComponentID', '=', 'payroll_component_t.ComponentID')
            ->join('employee_t', 'payroll_t.EmployeeID', '=', 'employee_t.EmployeeID')
            ->join('department_t', 'employee_t.DeptCode', '=', 'department_t.DeptCode')
            ->select(
                'payroll_item_t.PayrollID',
                'employee_t.EmployeeID',
                'employee_t.FirstName',
                'employee_t.LastName',
                'department_t.DeptName',
                'payroll_component_t.ComponentName',
                'payroll_component_t.ComponentType',
                'payroll_item_t.Amount'
            )
            ->when($deptCode !== 'DPT03', fn($q) => $q->where('employee_t.DeptCode', $deptCode))
            ->orderBy('payroll_item_t.PayrollID')
            ->get();

        // Summary Stat Cards Data (scoped automatically sa view ng naka-login na Head)
        $today = Carbon::today()->toDateString();
        $stats = [
            'employees'      => $employees->count(),
            'present_today'  => $attendances->where('AttendanceDate', $today)->count(),
            'pending_leaves' => $leaves->where('ApprovalStatus', 'Pending')->count(),
            'payrolls'       => $payrolls->count(),
        ];

        $departments = Department::all();
        $positions = Position::all();
        $permissions = json_decode(Storage::get('permissions.json'), true);
        $passwordOverrides = Storage::exists('password_overrides.json')
            ? json_decode(Storage::get('password_overrides.json'), true)
            : [];

        return view('admin', compact(
            'employees', 'allEmployees', 'attendances', 'leaves', 'payrolls', 'salaries', 'payrollItems',
            'departments', 'positions', 'permissions', 'passwordOverrides', 'search', 'deptFilter', 'stats'
        ));
    }

    public function storeEmployee(Request $request)
    {
        if (session('user.dept_code') !== 'DPT02') {
            abort(403, 'Access Denied: Only IT Head can add employees.');
        }

        $request->validate([
            'EmployeeID'       => 'required|alpha_num|max:50|unique:employee_t,EmployeeID',
            'DeptCode'         => 'required|exists:department_t,DeptCode',
            'PositionCode'     => 'required|exists:position_t,PositionCode',
            'FirstName'        => 'required|string|max:50',
            'LastName'         => 'required|string|max:50',
            'BirthDate'        => 'required|date|before:-18 years',
            'Gender'           => 'required|in:Male,Female',
            'ContactNo'        => ['required', 'regex:/^09\d{9}$/'],
            'Email'            => 'required|email|max:50|unique:employee_t,Email',
            'Address'          => 'required|string|max:50',
            'DateHired'        => 'required|date|after_or_equal:BirthDate',
            'EmploymentStatus' => 'required|in:Regular,Probationary,Contractual,Inactive',
        ], [
            'BirthDate.before' => 'The employee must be at least 18 years old.',
            'ContactNo.regex'  => 'The contact number must be an 11-digit Philippine mobile number.',
            'Email.unique'     => 'This email address is already being used by another employee.',
        ]);

        Employee::create($request->only([
            'EmployeeID', 'DeptCode', 'PositionCode', 'FirstName', 'LastName',
            'BirthDate', 'Gender', 'ContactNo', 'Email', 'Address', 'DateHired', 'EmploymentStatus'
        ]));

        return back()->with('success', "Employee {$request->EmployeeID} added successfully!");
    }

    public function updateEmployee(Request $request, $employeeId)
    {
        if (session('user.dept_code') !== 'DPT02') {
            abort(403, 'Access Denied: Only IT Head can edit employees.');
        }

        $employee = Employee::where('EmployeeID', $employeeId)->firstOrFail();

        $request->validate([
            'DeptCode'         => 'required|exists:department_t,DeptCode',
            'PositionCode'     => 'required|exists:position_t,PositionCode',
            'FirstName'        => 'required|string|max:50',
            'LastName'         => 'required|string|max:50',
            'BirthDate'        => 'required|date|before:-18 years',
            'Gender'           => 'required|in:Male,Female',
            'ContactNo'        => ['required', 'regex:/^09\d{9}$/'],
            'Email'            => "required|email|max:50|unique:employee_t,Email,{$employeeId},EmployeeID",
            'Address'          => 'required|string|max:50',
            'DateHired'        => 'required|date|after_or_equal:BirthDate',
            'EmploymentStatus' => 'required|in:Regular,Probationary,Contractual,Inactive',
        ], [
            'BirthDate.before' => 'The employee must be at least 18 years old.',
            'ContactNo.regex'  => 'The contact number must be an 11-digit Philippine mobile number.',
            'Email.unique'     => 'This email address is already being used by another employee.',
        ]);

        $employee->update($request->only([
            'DeptCode', 'PositionCode', 'FirstName', 'LastName',
            'BirthDate', 'Gender', 'ContactNo', 'Email', 'Address', 'DateHired', 'EmploymentStatus'
        ]));

        return back()->with('success', "Employee {$employeeId} updated successfully!");
    }

    public function updateEmployeePassword(Request $request)
    {
        if (session('user.dept_code') !== 'DPT02') {
            abort(403, 'Access Denied: Only IT Head can manage passwords.');
        }

        $request->validate([
            'EmployeeID'   => 'required|exists:employee_t,EmployeeID',
            'new_password' => 'nullable|string|min:4|max:100',
        ]);

        $overrides = Storage::exists('password_overrides.json')
            ? json_decode(Storage::get('password_overrides.json'), true)
            : [];

        if ($request->filled('new_password')) {
            $overrides[$request->EmployeeID] = $request->new_password;
            $msg = "Custom password set for {$request->EmployeeID}!";
        } else {
            unset($overrides[$request->EmployeeID]);
            $msg = "Password for {$request->EmployeeID} reset to default (LastName + BirthDate).";
        }

        Storage::put('password_overrides.json', json_encode($overrides, JSON_PRETTY_PRINT));
        return back()->with('success', $msg);
    }

    public function storePayroll(Request $request)
    {
        $request->validate([
            'EmployeeID'      => 'required|exists:employee_t,EmployeeID',
            'PayPeriodStart'  => 'required|date',
            'PayPeriodEnd'    => 'required|date|after_or_equal:PayPeriodStart',
            'GrossPay'        => 'required|numeric|min:1',
            'TotalDeductions' => 'required|numeric|min:0|lte:GrossPay',
            'PaymentDate'     => 'required|date',
            'PayrollStatus'   => 'required|in:Pending,Processed,Released',
        ], [
            'TotalDeductions.lte' => 'Total Deductions cannot be greater than Gross Pay.',
        ]);

        $duplicatePayroll = Payroll::where('EmployeeID', $request->EmployeeID)
            ->where('PayPeriodStart', $request->PayPeriodStart)
            ->where('PayPeriodEnd', $request->PayPeriodEnd)
            ->exists();

        if ($duplicatePayroll) {
            return back()->withErrors(['payroll' => 'Payroll has already been encoded for the employee for this pay period.']);
        }

        $nextPayrollId = (Payroll::max('PayrollID') ?? 1000) + 1;
        $netPay = $request->GrossPay - $request->TotalDeductions;

        Payroll::create([
            'PayrollID'       => $nextPayrollId,
            'EmployeeID'      => $request->EmployeeID,
            'PayPeriodStart'  => $request->PayPeriodStart,
            'PayPeriodEnd'    => $request->PayPeriodEnd,
            'GrossPay'        => $request->GrossPay,
            'TotalDeductions' => $request->TotalDeductions,
            'NetPay'          => $netPay,
            'PaymentDate'     => $request->PaymentDate,
            'PayrollStatus'   => $request->PayrollStatus,
        ]);

        return back()->with('success', "Payroll #{$nextPayrollId} encoded successfully!");
    }

    public function storeDepartment(Request $request)
    {
        $request->validate([
            'DeptCode' => 'required|alpha_num|max:50|unique:department_t,DeptCode',
            'DeptName' => 'required|string|max:50',
        ]);

        Department::create($request->only('DeptCode', 'DeptName'));
        return back()->with('success', 'Department added!');
    }

    public function updatePermissions(Request $request)
    {
        $current = json_decode(Storage::get('permissions.json'), true);
        $submitted = $request->input('perms', []);

        foreach ($current as $dept => $flags) {
            foreach ($flags as $key => $val) {
                $current[$dept][$key] = isset($submitted[$dept][$key]);
            }
        }

        Storage::put('permissions.json', json_encode($current, JSON_PRETTY_PRINT));
        return back()->with('success', 'Permissions updated! Will take effect upon next login.');
    }
}