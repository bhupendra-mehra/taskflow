<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ensures only active administrators can access the Laravel admin portal.
 */
class EnsureUserIsAdmin
{
    /**
     * Verify the authenticated user is an active administrator; otherwise clear the session and redirect to login.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isAdmin() || ! $user->isActive()) {
            $message = $user && ! $user->isActive()
                ? 'Your administrator account has been deactivated.'
                : 'You do not have permission to access the admin portal.';

            if ($user) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return redirect()
                ->route('admin.login')
                ->withErrors(['email' => $message]);
        }

        return $next($request);
    }
}
