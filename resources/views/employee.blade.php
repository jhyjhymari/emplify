<!DOCTYPE html>
<html>
<head>
    <title>Employee Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-primary px-4">
    <span class="navbar-brand">Employee Portal — {{ session('user.name') }} ({{ session('user.id') }})</span>
    <form method="POST" action="{{ route('logout') }}">@csrf <button class="btn btn-sm btn-light">Logout</button></form>
</nav>

<div class="container my-4">
    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif

    <div class="row g-4">
        <!-- Attendance Check-In / Check-Out -->
        <div class="col-md-5">
            <div class="card p-3 shadow-sm h-100">
                <h5>Today's Attendance ({{ date('Y-m-d') }})</h5>
                <p class="text-muted small mb-2">Department: {{ session('user.dept_name') }}</p>
                <div class="d-flex gap-2 mt-2">
                    <form method="POST" action="{{ route('attendance.in') }}">
                        @csrf
                        <button class="btn btn-success" {{ $todayAttendance ? 'disabled' : '' }}>Time In</button>
                    </form>
                    <form method="POST" action="{{ route('attendance.out') }}">
                        @csrf
                        <button class="btn btn-warning" {{ (!$todayAttendance || $todayAttendance->TimeOut) ? 'disabled' : '' }}>Time Out</button>
                    </form>
                </div>
                @if($todayAttendance)
                    <p class="mt-2 mb-0 small text-muted">
                        Time In: <strong>{{ $todayAttendance->TimeIn }}</strong> |
                        Time Out: <strong>{{ $todayAttendance->TimeOut ?? 'Not yet' }}</strong>
                    </p>
                @endif
            </div>
        </div>

        <!-- Leave Application Form -->
        <div class="col-md-7">
            <div class="card p-3 shadow-sm">
                <h5>File Leave Application</h5>
                <form method="POST" action="{{ route('leave.store') }}" class="row g-2">
                    @csrf
                    <div class="col-md-4">
                        <select name="LeaveTypeCode" class="form-select" required>
                            @foreach($leaveTypes as $lt)
                                <option value="{{ $lt->LeaveTypeCode }}">{{ $lt->LeaveName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4"><input type="date" name="StartDate" class="form-control" required></div>
                    <div class="col-md-4"><input type="date" name="EndDate" class="form-control" required></div>
                    <div class="col-md-9"><input type="text" name="Reason" class="form-control" placeholder="Reason for leave" required></div>
                    <div class="col-md-3"><button class="btn btn-primary w-100">Submit</button></div>
                </form>
            </div>
        </div>
    </div>

    <!-- Attendance History -->
    <div class="card p-3 mt-4 shadow-sm">
        <h5>My Attendance Logs</h5>
        <table class="table table-sm table-striped">
            <thead><tr><th>Date</th><th>Time In</th><th>Time Out</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($attendances as $att)
                <tr>
                    <td>{{ $att->AttendanceDate }}</td>
                    <td>{{ $att->TimeIn ?? '-' }}</td>
                    <td>{{ $att->TimeOut ?? '-' }}</td>
                    <td><span class="badge bg-info text-dark">{{ $att->AttendanceStatus }}</span></td>
                </tr>
                @empty
                <tr><td colspan="4" class="text-center text-muted">No attendance records yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Leave History -->
    <div class="card p-3 mt-4 shadow-sm">
        <h5>My Leave Applications</h5>
        <table class="table table-sm table-striped">
            <thead><tr><th>Code</th><th>Type</th><th>Dates</th><th>Reason</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($leaves as $lv)
                <tr>
                    <td>{{ $lv->LeaveCode }}</td>
                    <td>{{ $lv->leaveType->LeaveName ?? $lv->LeaveTypeCode }}</td>
                    <td>{{ $lv->StartDate }} to {{ $lv->EndDate }}</td>
                    <td>{{ $lv->Reason }}</td>
                    <td>
                        <span class="badge {{ $lv->ApprovalStatus === 'Approved' ? 'bg-success' : ($lv->ApprovalStatus === 'Rejected' ? 'bg-danger' : 'bg-secondary') }}">
                            {{ $lv->ApprovalStatus }}
                        </span>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center text-muted">No leave applications yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- My Payroll & Payslip History (Read-Only) -->
    <div class="card p-3 mt-4 shadow-sm">
        <h5>My Payroll History (Read-Only)</h5>
        <table class="table table-sm table-striped">
            <thead>
                <tr>
                    <th>Payroll ID</th>
                    <th>Pay Period</th>
                    <th>Gross Pay</th>
                    <th>Deductions</th>
                    <th>Net Pay</th>
                    <th>Payment Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payrolls as $pay)
                <tr>
                    <td>{{ $pay->PayrollID }}</td>
                    <td>{{ $pay->PayPeriodStart }} to {{ $pay->PayPeriodEnd }}</td>
                    <td>₱{{ number_format($pay->GrossPay, 2) }}</td>
                    <td>₱{{ number_format($pay->TotalDeductions, 2) }}</td>
                    <td><strong>₱{{ number_format($pay->NetPay, 2) }}</strong></td>
                    <td>{{ $pay->PaymentDate }}</td>
                    <td><span class="badge bg-success">{{ $pay->PayrollStatus }}</span></td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted">No payroll records yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
</body>
</html>