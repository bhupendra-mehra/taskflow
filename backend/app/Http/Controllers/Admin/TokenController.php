<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Displays and revokes active Laravel Sanctum personal access tokens across all users.
 */
class TokenController extends Controller
{
    /**
     * List active API tokens with owner details (resources/views/admin/tokens/index.blade.php).
     */
    public function index(): View
    {
        $tokens = PersonalAccessToken::query()
            ->with('tokenable')
            ->latest()
            ->paginate(20);

        return view('admin.tokens.index', [
            'tokens' => $tokens,
        ]);
    }

    /**
     * Revoke a single Sanctum token immediately and record the event in the audit log.
     */
    public function destroy(Request $request, PersonalAccessToken $token): RedirectResponse
    {
        $tokenName = $token->name;
        $ownerEmail = $token->tokenable?->email ?? 'unknown user';
        $tokenId = $token->id;
        $token->delete();

        AdminAuditLog::record(
            $request,
            'token.revoked',
            "Revoked API token \"{$tokenName}\" belonging to {$ownerEmail}.",
            null,
            ['token_id' => $tokenId, 'owner' => $ownerEmail],
        );

        return back()->with('success', "Token \"{$tokenName}\" revoked.");
    }
}
