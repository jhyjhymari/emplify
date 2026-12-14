<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center vh-100">
<div class="container" style="max-width: 420px;">
    <div class="card shadow-sm p-4">
        <h4 class="mb-3 text-center text-uppercase">{{ $roleType }} Login</h4>
        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('login.submit') }}">
            @csrf
            <input type="hidden" name="role_type" value="{{ $roleType }}">
            <div class="mb-3">
                <label class="form-label">Employee ID</label>
                <input type="text" name="employee_id" class="form-control" placeholder="" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" placeholder="" required>
            </div>
            <button class="btn btn-primary w-100">Login</button>
        </form>
        <a href="{{ route('home') }}" class="d-block text-center mt-3 text-decoration-none">← Back to Home</a>
    </div>
</div>
</body>
</html>