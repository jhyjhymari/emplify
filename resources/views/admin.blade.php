<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark px-4">
    <span class="navbar-brand">{{ session('user.dept_name') }} ({{ session('user.dept_code') }}) Head — {{ session('user.name') }}</span>
    <form method="POST" action="{{ route('logout') }}">@csrf <button class="btn btn-sm btn-light">Logout</button></form>
</nav>

<div class="container my-4">
    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif

    <!-- Summary Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card p-3 shadow-sm border-start border-primary border-4">
                <div class="text-muted small fw-bold text-uppercase">{{ session('user.dept_code') === 'DPT02' ? 'Total Employees' : 'Dept Employees' }}</div>
                <div class="fs-3 fw-bold">{{ $stats['employees'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card p-3 shadow-sm border-start border-success border-4">
                <div class="text-muted small fw-bold text-uppercase">Logs Today</div>
                <div class="fs-3 fw-bold">{{ $stats['present_today'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card p-3 shadow-sm border-start border-warning border-4">
                <div class="text-muted small fw-bold text-uppercase">Pending Leaves</div>
                <div class="fs-3 fw-bold">{{ $stats['pending_leaves'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card p-3 shadow-sm border-start border-info border-4">
                <div class="text-muted small fw-bold text-uppercase">Payroll Records</div>
                <div class="fs-3 fw-bold">{{ $stats['payrolls'] }}</div>
            </div>
        </div>
    </div>

    <!-- 1. Employee Directory (All Depts for IT Head; Isolated Dept for HR & Finance) -->
    <div class="card p-3 mb-4 shadow-sm">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h5 class="mb-0">
                    Employee Directory
                    <span class="badge bg-secondary ms-1">
                        {{ session('user.dept_code') === 'DPT02' ? 'All Departments (IT Admin)' : session('user.dept_name') . ' Only' }}
                    </span>
                </h5>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <form method="GET" action="{{ route('admin.dashboard') }}" class="d-flex gap-2">
                    <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search Name or ID">
                    
                    @if(session('user.dept_code') === 'DPT02')
                    <select name="dept_filter" class="form-select form-select-sm">
                        <option value="">All Departments</option>
                        @foreach($departments as $d)
                            <option value="{{ $d->DeptCode }}" {{ $deptFilter === $d->DeptCode ? 'selected' : '' }}>
                                {{ $d->DeptCode }} - {{ $d->DeptName }}
                            </option>
                        @endforeach
                    </select>
                    @endif

                    <button class="btn btn-sm btn-primary">Filter</button>
                </form>

                @if(session('user.dept_code') === 'DPT02')
                <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#addEmployeeModal">+ Add Employee</button>
                @endif
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-bordered align-middle text-nowrap">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Department</th>
                        <th>Position</th>
                        <th>Birth Date</th>
                        <th>Gender</th>
                        <th>Contact No</th>
                        <th>Email</th>
                        <th>Address</th>
                        <th>Date Hired</th>
                        <th>Status</th>
                        @if(session('user.dept_code') === 'DPT02')
                        <th>Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($employees as $emp)
                    <tr>
                        <td><strong>{{ $emp->EmployeeID }}</strong></td>
                        <td>{{ $emp->FirstName }} {{ $emp->LastName }}</td>
                        <td>{{ $emp->department->DeptName ?? $emp->DeptCode }}</td>
                        <td>{{ $emp->position->PositionName ?? $emp->PositionCode }}</td>
                        <td>{{ $emp->BirthDate }}</td>
                        <td>{{ $emp->Gender }}</td>
                        <td>{{ $emp->ContactNo }}</td>
                        <td>{{ $emp->Email }}</td>
                        <td>{{ $emp->Address }}</td>
                        <td>{{ $emp->DateHired }}</td>
                        <td>
                            <span class="badge {{ $emp->EmploymentStatus === 'Inactive' ? 'bg-danger' : 'bg-info text-dark' }}">
                                {{ $emp->EmploymentStatus }}
                            </span>
                        </td>
                        @if(session('user.dept_code') === 'DPT02')
                        <td>
                            <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editEmpModal{{ $emp->EmployeeID }}">Edit</button>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr><td colspan="12" class="text-center text-muted">No employees found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- IT Head Modals: Add & Edit Employees (All Departments) -->
    @if(session('user.dept_code') === 'DPT02')
        <!-- Add Employee Modal -->
        <div class="modal fade" id="addEmployeeModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <form method="POST" action="{{ route('admin.emp.store') }}" class="modal-content">
                    @csrf
                    <div class="modal-header"><h5 class="modal-title">Add New Employee (Any Department)</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body row g-2">
                        <div class="col-md-4"><label class="form-label small">Employee ID</label><input type="text" name="EmployeeID" class="form-control form-control-sm" placeholder="e.g. EMP07" required></div>
                        <div class="col-md-4">
                            <label class="form-label small">Department</label>
                            <select name="DeptCode" class="form-select form-select-sm" required>
                                @foreach($departments as $d)<option value="{{ $d->DeptCode }}">{{ $d->DeptCode }} - {{ $d->DeptName }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Position</label>
                            <select name="PositionCode" class="form-select form-select-sm" required>
                                @foreach($positions as $p)<option value="{{ $p->PositionCode }}">{{ $p->PositionCode }} - {{ $p->PositionName }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6"><label class="form-label small">First Name</label><input type="text" name="FirstName" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small">Last Name</label><input type="text" name="LastName" class="form-control form-control-sm" required></div>
                        <div class="col-md-4"><label class="form-label small">Birth Date</label><input type="date" name="BirthDate" class="form-control form-control-sm" required></div>
                        <div class="col-md-4">
                            <label class="form-label small">Gender</label>
                            <select name="Gender" class="form-select form-select-sm" required>
                                <option value="Male">Male</option><option value="Female">Female</option>
                            </select>
                        </div>
                        <div class="col-md-4"><label class="form-label small">Contact No (09XXXXXXXXX)</label><input type="text" name="ContactNo" class="form-control form-control-sm" placeholder="09171234567" required></div>
                        <div class="col-md-6"><label class="form-label small">Email</label><input type="email" name="Email" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small">Address</label><input type="text" name="Address" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small">Date Hired</label><input type="date" name="DateHired" class="form-control form-control-sm" required></div>
                        <div class="col-md-6">
                            <label class="form-label small">Employment Status</label>
                            <select name="EmploymentStatus" class="form-select form-select-sm" required>
                                <option value="Regular">Regular</option>
                                <option value="Probationary">Probationary</option>
                                <option value="Contractual">Contractual</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="submit" class="btn btn-success btn-sm">Save Employee</button></div>
                </form>
            </div>
        </div>

        <!-- Edit Employee Modals -->
        @foreach($employees as $emp)
        <div class="modal fade" id="editEmpModal{{ $emp->EmployeeID }}" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <form method="POST" action="{{ route('admin.emp.update', $emp->EmployeeID) }}" class="modal-content">
                    @csrf
                    <div class="modal-header"><h5 class="modal-title">Edit Employee: {{ $emp->EmployeeID }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body row g-2">
                        <div class="col-md-6">
                            <label class="form-label small">Department</label>
                            <select name="DeptCode" class="form-select form-select-sm" required>
                                @foreach($departments as $d)<option value="{{ $d->DeptCode }}" {{ $emp->DeptCode === $d->DeptCode ? 'selected' : '' }}>{{ $d->DeptCode }} - {{ $d->DeptName }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small">Position</label>
                            <select name="PositionCode" class="form-select form-select-sm" required>
                                @foreach($positions as $p)<option value="{{ $p->PositionCode }}" {{ $emp->PositionCode === $p->PositionCode ? 'selected' : '' }}>{{ $p->PositionCode }} - {{ $p->PositionName }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6"><label class="form-label small">First Name</label><input type="text" name="FirstName" value="{{ $emp->FirstName }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small">Last Name</label><input type="text" name="LastName" value="{{ $emp->LastName }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-4"><label class="form-label small">Birth Date</label><input type="date" name="BirthDate" value="{{ $emp->BirthDate }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-4">
                            <label class="form-label small">Gender</label>
                            <select name="Gender" class="form-select form-select-sm" required>
                                <option value="Male" {{ $emp->Gender === 'Male' ? 'selected' : '' }}>Male</option>
                                <option value="Female" {{ $emp->Gender === 'Female' ? 'selected' : '' }}>Female</option>
                            </select>
                        </div>
                        <div class="col-md-4"><label class="form-label small">Contact No (09XXXXXXXXX)</label><input type="text" name="ContactNo" value="{{ $emp->ContactNo }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small">Email</label><input type="email" name="Email" value="{{ $emp->Email }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small">Address</label><input type="text" name="Address" value="{{ $emp->Address }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small">Date Hired</label><input type="date" name="DateHired" value="{{ $emp->DateHired }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-6">
                            <label class="form-label small">Employment Status</label>
                            <select name="EmploymentStatus" class="form-select form-select-sm" required>
                                <option value="Regular" {{ $emp->EmploymentStatus === 'Regular' ? 'selected' : '' }}>Regular</option>
                                <option value="Probationary" {{ $emp->EmploymentStatus === 'Probationary' ? 'selected' : '' }}>Probationary</option>
                                <option value="Contractual" {{ $emp->EmploymentStatus === 'Contractual' ? 'selected' : '' }}>Contractual</option>
                                <option value="Inactive" {{ $emp->EmploymentStatus === 'Inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Update Employee</button></div>
                </form>
            </div>
        </div>
        @endforeach

        <!-- IT Head: Manage Employee Passwords -->
        <div class="card p-3 mb-4 shadow-sm">
            <h5>IT Head: Manage / Reset Employee Passwords</h5>
            <p class="small text-muted mb-2">Mag-set ng custom password para sa kahit sinong employee, o iwanang blangko ang New Password para i-reset sa default (<code>LastName + BirthDate</code>).</p>
            <form method="POST" action="{{ route('admin.emp.password') }}" class="row g-2 mb-3">
                @csrf
                <div class="col-md-4">
                    <select name="EmployeeID" class="form-select form-select-sm" required>
                        <option value="">-- Select Employee --</option>
                        @foreach($allEmployees as $emp)
                            <option value="{{ $emp->EmployeeID }}">
                                {{ $emp->EmployeeID }} - {{ $emp->FirstName }} {{ $emp->LastName }} ({{ $emp->DeptCode }})
                                {{ isset($passwordOverrides[$emp->EmployeeID]) ? '[Custom Password Active]' : '[Default]' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <input type="text" name="new_password" class="form-control form-control-sm" placeholder="New Custom Password (leave blank to reset)">
                </div>
                <div class="col-md-4">
                    <button class="btn btn-dark btn-sm w-100">Update / Reset Password</button>
                </div>
            </form>
        </div>
    @endif

    <!-- 2. Attendance Logs (Company-wide for HR Head DPT01; Dept-isolated for others) -->
    @if(session('user.permissions.view_attendance'))
    <div class="card p-3 mb-4 shadow-sm">
        <h5>{{ session('user.dept_code') === 'DPT01' ? 'Company-Wide Attendance Logs (All Departments)' : 'Department Attendance Logs' }}</h5>
        <table class="table table-sm table-striped">
            <thead><tr><th>Date</th><th>Employee</th><th>Dept</th><th>Time In</th><th>Time Out</th><th>Status</th></tr></thead>
            <tbody>
                @foreach($attendances as $att)
                <tr>
                    <td>{{ $att->AttendanceDate }}</td>
                    <td>{{ $att->employee->FirstName ?? '' }} {{ $att->employee->LastName ?? $att->EmployeeID }}</td>
                    <td>{{ $att->employee->DeptCode ?? '-' }}</td>
                    <td>{{ $att->TimeIn ?? '-' }}</td>
                    <td>{{ $att->TimeOut ?? '-' }}</td>
                    <td>{{ $att->AttendanceStatus }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <!-- 3. Leave Applications (Company-wide for HR Head DPT01; Dept-isolated for others) -->
    @if(session('user.permissions.approve_leave'))
    <div class="card p-3 mb-4 shadow-sm">
        <h5>{{ session('user.dept_code') === 'DPT01' ? 'Company-Wide Leave Applications (All Departments)' : 'Department Leave Applications' }}</h5>
        <table class="table table-sm table-striped">
            <thead><tr><th>Code</th><th>Employee</th><th>Dept</th><th>Type</th><th>Dates</th><th>Reason</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                @foreach($leaves as $lv)
                <tr>
                    <td>{{ $lv->LeaveCode }}</td>
                    <td>{{ $lv->employee->FirstName ?? '' }} {{ $lv->employee->LastName ?? $lv->EmployeeID }}</td>
                    <td>{{ $lv->employee->DeptCode ?? '-' }}</td>
                    <td>{{ $lv->leaveType->LeaveName ?? $lv->LeaveTypeCode }}</td>
                    <td>{{ $lv->StartDate }} to {{ $lv->EndDate }}</td>
                    <td>{{ $lv->Reason }}</td>
                    <td>
                        <span class="badge {{ $lv->ApprovalStatus === 'Approved' ? 'bg-success' : ($lv->ApprovalStatus === 'Rejected' ? 'bg-danger' : 'bg-secondary') }}">
                            {{ $lv->ApprovalStatus }}
                        </span>
                    </td>
                    <td>
                        @if($lv->ApprovalStatus === 'Pending')
                        <form method="POST" action="{{ route('admin.leave.status', $lv->LeaveCode) }}" class="d-inline" onsubmit="return confirm('Confirm action on leave {{ $lv->LeaveCode }}?')">
                            @csrf
                            <button name="status" value="Approved" class="btn btn-success btn-sm">Approve</button>
                            <button name="status" value="Rejected" class="btn btn-danger btn-sm">Reject</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <!-- 4. Finance Head: Company-Wide Basic Salaries, Payrolls & Itemized Deductions -->
    @if(session('user.permissions.view_payroll'))
    <div class="card p-3 mb-4 shadow-sm">
        <h5>Company-Wide Basic Salaries (All Departments)</h5>
        <table class="table table-sm table-bordered mb-4">
            <thead class="table-light">
                <tr>
                    <th>Salary ID</th>
                    <th>Employee</th>
                    <th>Department</th>
                    <th>Basic Salary</th>
                    <th>Effective Date</th>
                    <th>End Date</th>
                </tr>
            </thead>
            <tbody>
                @foreach($salaries as $sal)
                <tr>
                    <td>{{ $sal->SalaryID }}</td>
                    <td>{{ $sal->FirstName }} {{ $sal->LastName }} ({{ $sal->EmployeedID }})</td>
                    <td>{{ $sal->DeptName }}</td>
                    <td><strong>₱{{ number_format((float) preg_replace('/[^0-9.-]/', '', $sal->BasicSalary), 2) }}</strong></td>
                    <td>{{ $sal->EffectiveDate }}</td>
                    <td>{{ $sal->EndDate ?? 'Current' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <h5 class="mt-2">Encode New Payroll Record</h5>
        <form method="POST" action="{{ route('admin.payroll.store') }}" class="row g-2 mb-4 bg-light p-3 rounded border" onsubmit="return confirm('Save this payroll record?')">
            @csrf
            <div class="col-md-3">
                <label class="form-label small mb-1">Employee</label>
                <select name="EmployeeID" class="form-select form-select-sm" required>
                    <option value="">-- Select Employee --</option>
                    @foreach($allEmployees as $emp)
                        <option value="{{ $emp->EmployeeID }}">{{ $emp->EmployeeID }} - {{ $emp->FirstName }} {{ $emp->LastName }} ({{ $emp->DeptCode }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Period Start</label>
                <input type="date" name="PayPeriodStart" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Period End</label>
                <input type="date" name="PayPeriodEnd" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Gross Pay</label>
                <input type="number" step="0.01" id="grossPayInput" name="GrossPay" class="form-control form-control-sm" placeholder="0.00" oninput="updateNetPayPreview()" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Total Deductions</label>
                <input type="number" step="0.01" id="deductionsInput" name="TotalDeductions" class="form-control form-control-sm" placeholder="0.00" oninput="updateNetPayPreview()" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Payment Date</label>
                <input type="date" name="PaymentDate" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Status</label>
                <select name="PayrollStatus" class="form-select form-select-sm" required>
                    <option value="Pending">Pending</option>
                    <option value="Processed">Processed</option>
                    <option value="Released">Released</option>
                </select>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <div class="small fw-bold text-success mb-1">
                    Estimated Net Pay: <span id="netPayPreview">₱0.00</span>
                </div>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-primary btn-sm w-100">Save Payroll</button>
            </div>
        </form>

        <h5>Company-Wide Payroll Records (All Departments)</h5>
        <table class="table table-sm table-striped mb-4">
            <thead>
                <tr>
                    <th>Payroll ID</th>
                    <th>Employee</th>
                    <th>Dept</th>
                    <th>Period</th>
                    <th>Gross Pay</th>
                    <th>Deductions</th>
                    <th>Net Pay</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($payrolls as $pay)
                <tr>
                    <td>{{ $pay->PayrollID }}</td>
                    <td>{{ $pay->employee->FirstName ?? '' }} {{ $pay->employee->LastName ?? $pay->EmployeeID }}</td>
                    <td>{{ $pay->employee->DeptCode ?? '-' }}</td>
                    <td>{{ $pay->PayPeriodStart }} to {{ $pay->PayPeriodEnd }}</td>
                    <td>₱{{ number_format((float) preg_replace('/[^0-9.-]/', '', $pay->GrossPay), 2) }}</td>
                    <td>₱{{ number_format((float) preg_replace('/[^0-9.-]/', '', $pay->TotalDeductions), 2) }}</td>
                    <td><strong>₱{{ number_format((float) preg_replace('/[^0-9.-]/', '', $pay->NetPay), 2) }}</strong></td>
                    <td><span class="badge bg-success">{{ $pay->PayrollStatus }}</span></td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <h5>Company-Wide Itemized Earnings & Deductions Breakdown (SSS, PhilHealth, Pag-IBIG, Tax)</h5>
        <div class="table-responsive">
            <table class="table table-sm table-bordered">
                <thead class="table-light">
                    <tr>
                        <th>Payroll ID</th>
                        <th>Employee</th>
                        <th>Department</th>
                        <th>Component</th>
                        <th>Type</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($payrollItems as $item)
                    <tr>
                        <td>{{ $item->PayrollID }}</td>
                        <td>{{ $item->FirstName }} {{ $item->LastName }} ({{ $item->EmployeeID }})</td>
                        <td>{{ $item->DeptName }}</td>
                        <td>{{ $item->ComponentName }}</td>
                        <td>
                            <span class="badge {{ $item->ComponentType === 'Deduction' ? 'bg-danger' : 'bg-primary' }}">
                                {{ $item->ComponentType }}
                            </span>
                        </td>
                        <td>₱{{ number_format((float) preg_replace('/[^0-9.-]/', '', $item->Amount), 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <!-- 5. IT Head: Configure Departments -->
    @if(session('user.permissions.manage_departments'))
    <div class="card p-3 mb-4 shadow-sm">
        <h5>Configure Departments</h5>
        <form method="POST" action="{{ route('admin.dept.store') }}" class="row g-2 mb-3">
            @csrf
            <div class="col-md-3"><input type="text" name="DeptCode" class="form-control" placeholder="Code (e.g. DPT06)" required></div>
            <div class="col-md-6"><input type="text" name="DeptName" class="form-control" placeholder="Department Name" required></div>
            <div class="col-md-3"><button class="btn btn-primary w-100">Add Department</button></div>
        </form>
        <div class="small text-muted">
            Existing: @foreach($departments as $d) <span class="badge bg-secondary">{{ $d->DeptCode }}: {{ $d->DeptName }}</span> @endforeach
        </div>
    </div>
    @endif

    <!-- 6. IT Head: Granular Permission Control -->
    @if(session('user.permissions.manage_permissions'))
    <div class="card p-3 mb-4 shadow-sm">
        <h5>IT Head: Granular Permission Control</h5>
        <form method="POST" action="{{ route('admin.perms.update') }}" onsubmit="return confirm('Save updated department permissions?')">
            @csrf
            <table class="table table-sm table-bordered">
                <thead>
                    <tr>
                        <th>Department</th>
                        <th>Manage Depts</th>
                        <th>Manage Perms</th>
                        <th>View Attendance</th>
                        <th>Approve Leave</th>
                        <th>View Payroll</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($permissions as $dept => $flags)
                    <tr>
                        <td><strong>{{ $dept }}</strong></td>
                        @foreach($flags as $key => $enabled)
                        <td class="text-center">
                            <input type="checkbox" name="perms[{{ $dept }}][{{ $key }}]" {{ $enabled ? 'checked' : '' }}>
                        </td>
                        @endforeach
                    </tr>
                    @endforeach
                </tbody>
            </table>
            <button class="btn btn-dark">Save Permissions</button>
        </form>
    </div>
    @endif
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function updateNetPayPreview() {
    const gross = parseFloat(document.getElementById('grossPayInput')?.value) || 0;
    const ded = parseFloat(document.getElementById('deductionsInput')?.value) || 0;
    const net = gross - ded;
    const el = document.getElementById('netPayPreview');
    if (el) {
        el.textContent = '₱' + net.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        el.className = net < 0 ? 'text-danger' : 'text-success';
    }
}
</script>
</body>
</html>