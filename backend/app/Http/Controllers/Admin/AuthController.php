<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminLoginRequest;
use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;


/**
 * Handles session-based sign-in and sign-out for the Laravel admin portal.
 */
class AuthController extends Controller
{
    /**
     * Render the administrator login form (resources/views/admin/auth/login.blade.php).
     */
    public function showLogin(): View
    {
        return view('admin.auth.login');
    }

    /**
     * Authenticate an active administrator, regenerate the session, and log the sign-in.
     */
    public function login(AdminLoginRequest $request): RedirectResponse
    {
        $credentials = [
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
        ];

        if (! Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'The provided credentials do not match our records.',
            ]);
        }

        /** @var User $user */
        $user = Auth::guard('web')->user();

        if (! $user->isAdmin() || ! $user->isActive()) {
            $message = ! $user->isActive()
                ? 'This account has been deactivated.'
                : 'This account does not have administrator privileges.';

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages(['email' => $message]);
        }

        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        AdminAuditLog::record(
            $request,
            'auth.login',
            "Administrator {$user->email} signed in to the admin portal.",
            $user,
            null,
            $user,
        );

        return redirect()->intended(route('admin.dashboard'));
    }

    /**
     * Log the sign-out event, invalidate the session, regenerate CSRF token, and redirect to login.
     */
    public function logout(Request $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user) {
            AdminAuditLog::record(
                $request,
                'auth.logout',
                "Administrator {$user->email} signed out of the admin portal.",
                $user,
                null,
                $user,
            );
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
