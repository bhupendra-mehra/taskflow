<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Single-action controller for the admin portal overview dashboard.
 */
class DashboardController extends Controller
{
    /**
     * Gather platform KPIs, task breakdown, system health, and recent activity
     * for resources/views/admin/dashboard.blade.php.
     */
    public function __invoke(): View
    {
        $dbConnected = false;
        $dbDriver = (string) config('database.default');
        $dbVersion = null;

        try {
            $pdo = DB::connection()->getPdo();
            $dbConnected = true;
            $dbVersion = $pdo->getAttribute(\PDO::ATTR_SERVER_VERSION);
        } catch (\Throwable) {
            $dbConnected = false;
        }

        $totalUsers = User::count();
        $activeUsers = User::where('is_active', true)->count();
        $adminUsers = User::role(User::ROLE_ADMIN)->count();

        $totalTasks = Task::count();
        $pendingTasks = Task::status('pending')->count();
        $inProgressTasks = Task::status('in_progress')->count();
        $completedTasks = Task::status('completed')->count();
        $overdueTasks = Task::where('status', '!=', 'completed')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', today())
            ->count();

        $activeTokens = PersonalAccessToken::count();

        $recentTasks = Task::with('user:id,name,email')
            ->latest()
            ->limit(6)
            ->get();

        $recentLogs = AdminAuditLog::with('admin:id,name,email')
            ->latest('created_at')
            ->limit(8)
            ->get();

        $completionRate = $totalTasks > 0
            ? (int) round(($completedTasks / $totalTasks) * 100)
            : 0;

        return view('admin.dashboard', [
            'metrics' => [
                'total_users' => $totalUsers,
                'active_users' => $activeUsers,
                'admin_users' => $adminUsers,
                'total_tasks' => $totalTasks,
                'pending_tasks' => $pendingTasks,
                'in_progress_tasks' => $inProgressTasks,
                'completed_tasks' => $completedTasks,
                'overdue_tasks' => $overdueTasks,
                'completion_rate' => $completionRate,
                'active_tokens' => $activeTokens,
            ],
            'system' => [
                'db_connected' => $dbConnected,
                'db_driver' => $dbDriver,
                'db_version' => $dbVersion,
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'environment' => (string) config('app.env'),
                'debug' => (bool) config('app.debug'),
            ],
            'recentTasks' => $recentTasks,
            'recentLogs' => $recentLogs,
        ]);
    }
}
