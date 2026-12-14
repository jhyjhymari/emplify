<!DOCTYPE html>
<html>
<head>
    <title>Employee Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center vh-100">
<div class="container text-center">
    <h1 class="fw-bold mb-2">EMPLIFY</h1>
    <p class="text-muted mb-4">Select your portal to continue</p>
    <div class="d-flex justify-content-center gap-3">
        <a href="{{ route('login', ['type' => 'employee']) }}" class="btn btn-primary btn-lg px-4">Employee Access</a>
        <a href="{{ route('login', ['type' => 'admin']) }}" class="btn btn-dark btn-lg px-4">Admin Access</a>
    </div>
</div>
</body>
</html>