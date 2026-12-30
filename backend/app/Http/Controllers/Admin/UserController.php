<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Manages user accounts, roles, status toggles, and API token revocation in the admin portal.
 */
class UserController extends Controller
{
    /**
     * List users with search, role, and status filters (resources/views/admin/users/index.blade.php).
     */
    public function index(Request $request): View
    {
        $search = (string) $request->query('search', '');
        $role = (string) $request->query('role', '');
        $status = (string) $request->query('status', '');

        $users = User::query()
            ->withCount(['tasks', 'tokens'])
            ->when($search !== '', fn ($query) => $query->search($search))
            ->when(in_array($role, [User::ROLE_ADMIN, User::ROLE_USER], true), fn ($query) => $query->role($role))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'filters' => [
                'search' => $search,
                'role' => $role,
                'status' => $status,
            ],
        ]);
    }

    /**
     * Show the create-user form (resources/views/admin/users/create.blade.php).
     */
    public function create(): View
    {
        return view('admin.users.create');
    }

    /**
     * Persist a new user with explicit role/status assignment and record an audit log.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = new User([
            'name' => trim($data['name']),
            'email' => mb_strtolower(trim($data['email'])),
            'password' => $data['password'],
        ]);
        $user->role = $data['role'];
        $user->is_active = $request->boolean('is_active', true);
        $user->save();

        AdminAuditLog::record(
            $request,
            'user.created',
            "Created user {$user->email} with role {$user->role}.",
            $user,
            ['role' => $user->role, 'is_active' => $user->is_active],
        );

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', "User {$user->name} created.");
    }

    /**
     * Show a user's profile, task counts, active tokens, and audit history (resources/views/admin/users/show.blade.php).
     */
    public function show(User $user): View
    {
        $user->loadCount([
            'tasks',
            'tasks as pending_tasks_count' => fn ($query) => $query->where('status', 'pending'),
            'tasks as in_progress_tasks_count' => fn ($query) => $query->where('status', 'in_progress'),
            'tasks as completed_tasks_count' => fn ($query) => $query->where('status', 'completed'),
            'tokens',
        ]);

        $tasks = $user->tasks()->latest()->limit(10)->get();
        $tokens = $user->tokens()->latest()->get();
        $auditLogs = AdminAuditLog::with('admin:id,name,email')
            ->where('subject_type', 'User')
            ->where('subject_id', $user->id)
            ->latest('created_at')
            ->limit(10)
            ->get();

        return view('admin.users.show', [
            'managedUser' => $user,
            'tasks' => $tasks,
            'tokens' => $tokens,
            'auditLogs' => $auditLogs,
        ]);
    }

    /**
     * Show the edit-user form (resources/views/admin/users/edit.blade.php).
     */
    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'managedUser' => $user,
        ]);
    }

    /**
     * Update a user while preventing self-lockout or demoting/deactivating the last active admin.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        /** @var User $actor */
        $actor = $request->user();

        $nextRole = $data['role'];
        $nextActive = $request->boolean('is_active');

        if ($user->id === $actor->id && $nextRole !== User::ROLE_ADMIN) {
            return back()->withInput()->with('error', 'You cannot remove your own administrator role.');
        }

        if ($user->id === $actor->id && ! $nextActive) {
            return back()->withInput()->with('error', 'You cannot deactivate your own account.');
        }

        $losingAdminAccess = $user->isAdmin() && $user->isActive()
            && ($nextRole !== User::ROLE_ADMIN || ! $nextActive);

        if ($losingAdminAccess && $this->isLastActiveAdmin($user)) {
            return back()->withInput()->with('error', 'Cannot demote or deactivate the last active administrator.');
        }

        $changes = [
            'role_from' => $user->role,
            'role_to' => $nextRole,
            'active_from' => $user->is_active,
            'active_to' => $nextActive,
            'password_reset' => ! empty($data['password']),
        ];

        $user->name = trim($data['name']);
        $user->email = mb_strtolower(trim($data['email']));
        $user->role = $nextRole;
        $user->is_active = $nextActive;

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();

        if (! $nextActive) {
            $this->terminateUserAccess($user);
        }

        AdminAuditLog::record(
            $request,
            'user.updated',
            "Updated user {$user->email}.",
            $user,
            $changes,
        );

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', "User {$user->name} updated.");
    }

    /**
     * Toggle a user's active status and revoke tokens/sessions immediately when deactivated.
     */
    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if ($user->id === $actor->id) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        if ($user->isActive() && $user->isAdmin() && $this->isLastActiveAdmin($user)) {
            return back()->with('error', 'Cannot deactivate the last active administrator.');
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        if (! $user->is_active) {
            $this->terminateUserAccess($user);
        }

        $label = $user->is_active ? 'activated' : 'deactivated';

        AdminAuditLog::record(
            $request,
            'user.status_toggled',
            "User {$user->email} {$label}.",
            $user,
            ['is_active' => $user->is_active],
        );

        return back()->with('success', "User {$user->name} {$label}.");
    }

    /**
     * Revoke all Sanctum personal access tokens belonging to the user.
     */
    public function revokeTokens(Request $request, User $user): RedirectResponse
    {
        $count = $user->tokens()->count();
        $user->tokens()->delete();

        AdminAuditLog::record(
            $request,
            'user.tokens_revoked',
            "Revoked {$count} API token(s) for {$user->email}.",
            $user,
            ['revoked_count' => $count],
        );

        return back()->with('success', "Revoked {$count} API token(s) for {$user->name}.");
    }

    /**
     * Permanently delete a user (and cascade tasks) with self-delete and last-admin guards.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if ($user->id === $actor->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($user->isAdmin() && $user->isActive() && $this->isLastActiveAdmin($user)) {
            return back()->with('error', 'Cannot delete the last active administrator.');
        }

        $email = $user->email;
        $id = $user->id;
        $taskCount = $user->tasks()->count();

        $this->terminateUserAccess($user);
        $user->delete();

        AdminAuditLog::record(
            $request,
            'user.deleted',
            "Deleted user {$email} (ID {$id}) and {$taskCount} associated task(s).",
            null,
            ['deleted_user_id' => $id, 'deleted_email' => $email, 'deleted_tasks' => $taskCount],
        );

        return redirect()
            ->route('admin.users.index')
            ->with('success', "User {$email} deleted.");
    }

    /**
     * Check whether the given user is the sole remaining active administrator.
     */
    private function isLastActiveAdmin(User $user): bool
    {
        return User::role(User::ROLE_ADMIN)
            ->where('is_active', true)
            ->where('id', '!=', $user->id)
            ->count() === 0;
    }

    /**
     * Immediately invalidate all Sanctum tokens and database sessions for a user.
     */
    private function terminateUserAccess(User $user): void
    {
        $user->tokens()->delete();

        if (config('session.driver') === 'database' && Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
    }
}
