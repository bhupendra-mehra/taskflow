@extends('admin.layouts.admin')

@section('title', 'Audit Logs')

@section('content')
    <div class="page-header">
        <div>
            <h2>Admin Audit Logs</h2>
            <p>Immutable trail of administrator sign-ins, account changes, task edits, and token revocations.</p>
        </div>
    </div>

    <section class="card">
        <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="filter-bar">
            <div class="filter-field">
                <label for="search">Search</label>
                <input id="search" type="search" name="search" value="{{ $filters['search'] }}" placeholder="Description, action, or IP...">
            </div>

            <div class="filter-field compact">
                <label for="action">Action</label>
                <select id="action" name="action">
                    <option value="">All actions</option>
                    @foreach ($actions as $actionName)
                        <option value="{{ $actionName }}" @selected($filters['action'] === $actionName)>{{ $actionName }}</option>
                    @endforeach
                </select>
            </div>

            <div class="filter-field compact">
                <label for="admin_id">Administrator</label>
                <select id="admin_id" name="admin_id">
                    <option value="">All admins</option>
                    @foreach ($admins as $admin)
                        <option value="{{ $admin->id }}" @selected((string) $filters['admin_id'] === (string) $admin->id)>
                            {{ $admin->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="table-actions">
                <button type="submit" class="btn">Filter</button>
                @if ($filters['search'] !== '' || $filters['action'] !== '' || $filters['admin_id'] !== '')
                    <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-secondary">Reset</a>
                @endif
            </div>
        </form>

        @if ($logs->isEmpty())
            <div class="empty-state">No audit log entries matched your filters.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>Action</th>
                            <th>Description</th>
                            <th>Administrator</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td class="cell-sub" style="white-space: nowrap;">
                                    {{ $log->created_at?->format('Y-m-d H:i:s') }}
                                </td>
                                <td>
                                    <span class="badge badge-mono">{{ $log->action }}</span>
                                </td>
                                <td>
                                    <div>{{ $log->description }}</div>
                                    @if ($log->subject_type)
                                        <div class="cell-sub">{{ $log->subject_type }} #{{ $log->subject_id }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if ($log->admin)
                                        <a href="{{ route('admin.users.show', $log->admin) }}">{{ $log->admin->name }}</a>
                                    @else
                                        <span class="text-muted">System</span>
                                    @endif
                                </td>
                                <td class="cell-sub">{{ $log->ip_address ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $logs->links('admin.partials.pagination') }}
        @endif
    </section>
@endsection
