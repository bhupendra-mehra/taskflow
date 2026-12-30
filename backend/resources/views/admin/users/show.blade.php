@extends('admin.layouts.admin')

@section('title', $managedUser->name)

@section('content')
    <div class="page-header">
        <div>
            <h2>
                {{ $managedUser->name }}
                <span class="badge {{ $managedUser->isAdmin() ? 'badge-admin' : '' }}">{{ $managedUser->role }}</span>
                <span class="badge {{ $managedUser->isActive() ? 'badge-active' : 'badge-inactive' }}">
                    {{ $managedUser->isActive() ? 'Active' : 'Inactive' }}
                </span>
            </h2>
            <p>{{ $managedUser->email }}</p>
        </div>

        <div class="table-actions">
            <a href="{{ route('admin.tasks.create', ['user_id' => $managedUser->id]) }}" class="btn btn-secondary">Assign Task</a>
            <a href="{{ route('admin.users.edit', $managedUser) }}" class="btn">Edit User</a>
            @if ($managedUser->id !== auth()->id())
                <form method="POST"
                      action="{{ route('admin.users.destroy', $managedUser) }}"
                      class="inline-form"
                      data-confirm="Permanently delete {{ $managedUser->email }} and all {{ $managedUser->tasks_count }} associated task(s)?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid-profile">
        <div>
            <section class="card">
                <div class="card-header">
                    <h3>Account Details</h3>
                    @if ($managedUser->id !== auth()->id())
                        <form method="POST"
                              action="{{ route('admin.users.toggle-status', $managedUser) }}"
                              class="inline-form"
                              data-confirm="{{ $managedUser->isActive() ? 'Deactivate this user and revoke all active sessions/tokens?' : 'Reactivate this user?' }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn {{ $managedUser->isActive() ? 'btn-danger' : 'btn-success' }} btn-sm">
                                {{ $managedUser->isActive() ? 'Deactivate Account' : 'Activate Account' }}
                            </button>
                        </form>
                    @endif
                </div>
                <div class="card-body">
                    <dl class="kv-list">
                        <dt>User ID</dt>
                        <dd>#{{ $managedUser->id }}</dd>

                        <dt>Email</dt>
                        <dd>{{ $managedUser->email }}</dd>

                        <dt>Role</dt>
                        <dd>{{ ucfirst($managedUser->role) }}</dd>

                        <dt>Status</dt>
                        <dd>{{ $managedUser->isActive() ? 'Active' : 'Deactivated' }}</dd>

                        <dt>Last Login</dt>
                        <dd>{{ $managedUser->last_login_at?->toDayDateTimeString() ?? 'Never' }}</dd>

                        <dt>Created</dt>
                        <dd>{{ $managedUser->created_at?->toDayDateTimeString() }}</dd>

                        <dt>Task Summary</dt>
                        <dd>
                            {{ $managedUser->tasks_count }} total
                            ({{ $managedUser->pending_tasks_count }} pending,
                            {{ $managedUser->in_progress_tasks_count }} in progress,
                            {{ $managedUser->completed_tasks_count }} completed)
                        </dd>
                    </dl>
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <h3>Recent Tasks ({{ $managedUser->tasks_count }})</h3>
                    <a href="{{ route('admin.tasks.index', ['user_id' => $managedUser->id]) }}" class="btn btn-secondary btn-sm">
                        View all
                    </a>
                </div>
                @if ($tasks->isEmpty())
                    <div class="empty-state">No tasks assigned to this user.</div>
                @else
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Status</th>
                                    <th>Due Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($tasks as $task)
                                    <tr>
                                        <td>
                                            <a href="{{ route('admin.tasks.edit', $task) }}" class="cell-primary">{{ $task->title }}</a>
                                        </td>
                                        <td><span class="badge badge-{{ $task->status }}">{{ str_replace('_', ' ', $task->status) }}</span></td>
                                        <td class="cell-sub">{{ $task->due_date?->toDateString() ?? 'Not set' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <div>
            <section class="card">
                <div class="card-header">
                    <h3>Active API Tokens ({{ $managedUser->tokens_count }})</h3>
                    @if ($managedUser->tokens_count > 0)
                        <form method="POST"
                              action="{{ route('admin.users.tokens.destroy', $managedUser) }}"
                              class="inline-form"
                              data-confirm="Revoke all API tokens for {{ $managedUser->email }}?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">Revoke All</button>
                        </form>
                    @endif
                </div>
                @if ($tokens->isEmpty())
                    <div class="empty-state">No active Sanctum tokens.</div>
                @else
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Token</th>
                                    <th>Last Used</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($tokens as $token)
                                    <tr>
                                        <td>
                                            <div class="cell-primary">{{ $token->name }}</div>
                                            <div class="cell-sub">Created {{ $token->created_at?->diffForHumans() }}</div>
                                        </td>
                                        <td class="cell-sub">{{ $token->last_used_at?->diffForHumans() ?? 'Never' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="card">
                <div class="card-header">
                    <h3>Audit History</h3>
                </div>
                @if ($auditLogs->isEmpty())
                    <div class="empty-state">No audit events recorded for this user.</div>
                @else
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Event</th>
                                    <th>When</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($auditLogs as $log)
                                    <tr>
                                        <td>
                                            <span class="badge badge-mono">{{ $log->action }}</span>
                                            <div class="cell-sub">{{ $log->description }}</div>
                                            <div class="cell-sub">by {{ $log->admin?->name ?? 'System' }}</div>
                                        </td>
                                        <td class="cell-sub">{{ $log->created_at?->diffForHumans() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
