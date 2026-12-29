<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noimageindex">
    <title>@yield('title') · Agri Staff Bulk Data Feeder</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/app.css') }}" rel="stylesheet">
</head>
<body class="login-page">
    <div class="card login-card text-center error-shell">
        <img class="error-logo" src="{{ asset('assets/img/logo.png') }}" alt="Agri Staff Logo">
        <h1 class="h4 mt-3">@yield('heading')</h1>
        <p class="text-muted">@yield('message')</p>
        <a class="btn btn-success" href="{{ url('/') }}">Back to Agri Staff</a>
        <p class="small text-muted mt-3 mb-0">&copy; {{ date('Y') }} Agri Staff Bulk Data Feeder. All rights reserved.</p>
    </div>
</body>
</html>
