<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin Sign In') — {{ config('app.name', 'TaskFlow') }}</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="auth-page">
    <main class="auth-card">
        <div class="auth-brand">
            <span class="brand-mark">TF</span>
            <div>
                <strong>{{ config('app.name', 'TaskFlow') }}</strong>
                <span>Administration</span>
            </div>
        </div>

        @yield('content')
    </main>
</body>
</html>
