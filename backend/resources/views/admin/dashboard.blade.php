@extends('admin.layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <div class="page-header">
        <div>
            <h2>System Overview</h2>
            <p>Users, tasks, security tokens, and platform health at a glance.</p>
        </div>
        <div class="table-actions">
            <a href="{{ route('admin.users.create') }}" class="btn btn-secondary">New User</a>
            <a href="{{ route('admin.tasks.create') }}" class="btn">New Task</a>
        </div>
    </div>

    @if ($system['environment'] === 'production' && $system['debug'])
        <div class="alert alert-warning">
            <strong>Security warning:</strong> <code>APP_DEBUG</code> is enabled in production. Disable it in your environment configuration.
        </div>
    @endif

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Total Users</div>
            <div class="stat-value">{{ number_format($metrics['total_users']) }}</div>
            <div class="stat-meta">{{ $metrics['active_users'] }} active &middot; {{ $metrics['admin_users'] }} admin(s)</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Total Tasks</div>
            <div class="stat-value">{{ number_format($metrics['total_tasks']) }}</div>
            <div class="stat-meta">{{ $metrics['completion_rate'] }}% completion rate</div>
        </div>

        <div class="stat-card {{ $metrics['overdue_tasks'] > 0 ? 'danger' : 'success' }}">
            <div class="stat-label">Overdue Tasks</div>
            <div class="stat-value">{{ number_format($metrics['overdue_tasks']) }}</div>
            <div class="stat-meta">{{ $metrics['pending_tasks'] }} pending &middot; {{ $metrics['in_progress_tasks'] }} in progress</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Active API Tokens</div>
            <div class="stat-value">{{ number_format($metrics['active_tokens']) }}</div>
            <div class="stat-meta"><a href="{{ route('admin.tokens.index') }}">Manage Sanctum tokens</a></div>
        </div>
    </div>

    <div class="grid-2">
        <section class="card">
            <div class="card-header">
                <h3>Task Status Breakdown</h3>
                <a href="{{ route('admin.tasks.index') }}" class="btn btn-secondary btn-sm">View all</a>
            </div>
            <div class="card-body">
                @php
                    $total = max(1, $metrics['total_tasks']);
                    $segments = [
                        ['key' => 'pending', 'label' => 'Pending', 'count' => $metrics['pending_tasks']],
                        ['key' => 'in_progress', 'label' => 'In progress', 'count' => $metrics['in_progress_tasks']],
                        ['key' => 'completed', 'label' => 'Completed', 'count' => $metrics['completed_tasks']],
                    ];
                @endphp
                <div class="breakdown-list">
                    @foreach ($segments as $segment)
                        @php $pct = $metrics['total_tasks'] > 0 ? round(($segment['count'] / $total) * 100) : 0; @endphp
                        <div>
                            <div class="breakdown-label">
                                <span>{{ $segment['label'] }}</span>
                                <span class="text-muted">{{ $segment['count'] }} ({{ $pct }}%)</span>
                            </div>
                            <div class="progress-track">
                                <div class="progress-bar {{ $segment['key'] }}" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h3>Platform Health</h3>
                <span class="badge {{ $system['db_connected'] ? 'badge-success' : 'badge-danger' }}">
                    {{ $system['db_connected'] ? 'Healthy' : 'DB Offline' }}
                </span>
            </div>
            <div class="card-body">
                <dl class="kv-list">
                    <dt>Environment</dt>
                    <dd><span class="badge badge-info">{{ $system['environment'] }}</span></dd>

                    <dt>Database</dt>
                    <dd>
                        {{ $system['db_driver'] }}
                        @if ($system['db_version'])
                            <span class="text-muted">({{ $system['db_version'] }})</span>
                        @endif
                    </dd>

                    <dt>Laravel</dt>
                    <dd>{{ $system['laravel_version'] }}</dd>

                    <dt>PHP</dt>
                    <dd>{{ $system['php_version'] }}</dd>

                    <dt>Debug Mode</dt>
                    <dd>{{ $system['debug'] ? 'Enabled' : 'Disabled' }}</dd>
                </dl>
            </div>
        </section>
    </div>

    <div class="grid-2">
        <section class="card">
            <div class="card-header">
                <h3>Recent Tasks</h3>
                <a href="{{ route('admin.tasks.index') }}" class="btn btn-secondary btn-sm">Manage tasks</a>
            </div>
            @if ($recentTasks->isEmpty())
                <div class="empty-state">No tasks created yet.</div>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Task</th>
                                <th>Owner</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentTasks as $task)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.tasks.edit', $task) }}" class="cell-primary">
                                            {{ $task->title }}
                                        </a>
                                        <div class="cell-sub">
                                            Due: {{ $task->due_date?->toDateString() ?? 'Not set' }}
                                        </div>
                                    </td>
                                    <td>
                                        @if ($task->user)
                                            <a href="{{ route('admin.users.show', $task->user) }}">{{ $task->user->name }}</a>
                                        @else
                                            <span class="text-muted">Unknown</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge badge-{{ $task->status }}">{{ str_replace('_', ' ', $task->status) }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card">
            <div class="card-header">
                <h3>Recent Admin Activity</h3>
                <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-secondary btn-sm">Audit logs</a>
            </div>
            @if ($recentLogs->isEmpty())
                <div class="empty-state">No audit activity recorded yet.</div>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Action</th>
                                <th>Actor</th>
                                <th>When</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentLogs as $log)
                                <tr>
                                    <td>
                                        <span class="badge badge-mono">{{ $log->action }}</span>
                                        <div class="cell-sub">{{ $log->description }}</div>
                                    </td>
                                    <td>{{ $log->admin?->name ?? 'System' }}</td>
                                    <td class="cell-sub">{{ $log->created_at?->diffForHumans() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
