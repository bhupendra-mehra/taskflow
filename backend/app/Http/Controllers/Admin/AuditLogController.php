<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Provides searchable, filterable read-only access to the immutable admin audit trail.
 */
class AuditLogController extends Controller
{
    /**
     * List audit log entries filtered by search, action, and admin (resources/views/admin/audit-logs/index.blade.php).
     */
    public function index(Request $request): View
    {
        $search = (string) $request->query('search', '');
        $action = (string) $request->query('action', '');
        $adminId = $request->query('admin_id');

        $logs = AdminAuditLog::query()
            ->with('admin:id,name,email')
            ->when($search !== '', fn ($query) => $query->search($search))
            ->when($action !== '', fn ($query) => $query->where('action', $action))
            ->when($adminId !== null && $adminId !== '', fn ($query) => $query->where('admin_id', (int) $adminId))
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        $actions = AdminAuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        $admins = User::role(User::ROLE_ADMIN)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('admin.audit-logs.index', [
            'logs' => $logs,
            'actions' => $actions,
            'admins' => $admins,
            'filters' => [
                'search' => $search,
                'action' => $action,
                'admin_id' => $adminId ?? '',
            ],
        ]);
    }
}
