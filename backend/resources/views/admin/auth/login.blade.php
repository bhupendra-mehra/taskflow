@extends('admin.layouts.auth')

@section('title', 'Admin Sign In')

@section('content')
    <h1>Sign in to Admin</h1>
    <p class="auth-subtitle">Restricted area. Authorized administrators only.</p>

    @if ($errors->any())
        <div class="alert alert-error" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('admin.login.store') }}" novalidate>
        @csrf

        <div class="form-group">
            <label for="email">Email address</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                autocomplete="username"
                required
                autofocus
                placeholder="admin@example.com"
            >
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input
                id="password"
                type="password"
                name="password"
                autocomplete="current-password"
                required
                placeholder="Enter your password"
            >
        </div>

        <div class="form-group">
            <label class="checkbox-row">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                <span>Keep me signed in</span>
            </label>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-block">Sign in</button>
        </div>
    </form>
@endsection
