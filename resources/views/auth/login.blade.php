<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0f3d2e">
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noimageindex">
    <meta name="googlebot" content="noindex, nofollow, noarchive, nosnippet, noimageindex">
    <title>Sign in · Agri Staff Bulk Data Feeder</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ asset('assets/img/favicon.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('assets/img/apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="{{ asset('assets/css/app.css') }}" rel="stylesheet">
</head>
<body class="login-page">
<div class="login-shell">
    <div class="login-aside">
        <img src="{{ asset('assets/img/logo.png') }}" alt="Agri Staff Logo">
        <h1 class="h3 mt-3 mb-2">Agri Staff</h1>
        <p class="mb-4">Bulk Data Feeder for the agriculture staff directory and mobile app.</p>
        <p class="small mb-1">Television and Farm Broadcasting Service</p>
        <p class="small mb-0">National Agriculture Information and Communication Center</p>
    </div>
    <div class="login-card">
        <h2 class="h4 mb-1">Sign in</h2>
        <p class="text-muted mb-4">Use your staff admin account to continue.</p>
        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('login') }}" autocomplete="on">
            @csrf
            <div class="mb-3">
                <label class="form-label" for="username">Username</label>
                <input class="form-control" id="username" name="username" value="{{ old('username') }}" maxlength="50" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Password</label>
                <div class="input-group">
                    <input class="form-control" id="password" type="password" name="password" maxlength="255" required>
                    <button class="btn btn-outline-secondary" type="button" data-toggle-password="#password">Show</button>
                </div>
            </div>
            <button class="btn btn-success w-100">Sign in</button>
        </form>
        <p class="small text-muted text-center mt-4 mb-0">&copy; {{ date('Y') }} Agri Staff Bulk Data Feeder. All rights reserved.</p>
    </div>
</div>
<script src="{{ asset('assets/js/app.js') }}"></script>
</body>
</html>
