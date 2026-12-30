@extends('admin.layouts.admin')

@section('title', 'Users')

@section('content')
    <div class="page-header">
        <div>
            <h2>Users</h2>
            <p>Manage user accounts, roles, access status, and API tokens.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="btn">New User</a>
    </div>

    <section class="card">
        <form method="GET" action="{{ route('admin.users.index') }}" class="filter-bar">
            <div class="filter-field">
                <label for="search">Search</label>
                <input id="search" type="search" name="search" value="{{ $filters['search'] }}" placeholder="Name or email...">
            </div>

            <div class="filter-field compact">
                <label for="role">Role</label>
                <select id="role" name="role">
                    <option value="">All roles</option>
                    <option value="admin" @selected($filters['role'] === 'admin')>Admin</option>
                    <option value="user" @selected($filters['role'] === 'user')>User</option>
                </select>
            </div>

            <div class="filter-field compact">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">All statuses</option>
                    <option value="active" @selected($filters['status'] === 'active')>Active</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>Inactive</option>
                </select>
            </div>

            <div class="table-actions">
                <button type="submit" class="btn">Filter</button>
                @if ($filters['search'] !== '' || $filters['role'] !== '' || $filters['status'] !== '')
                    <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Reset</a>
                @endif
            </div>
        </form>

        @if ($users->isEmpty())
            <div class="empty-state">No users matched your filters.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Tasks</th>
                            <th>Tokens</th>
                            <th>Last Login</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $managedUser)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.users.show', $managedUser) }}" class="cell-primary">
                                        {{ $managedUser->name }}
                                    </a>
                                    <div class="cell-sub">{{ $managedUser->email }}</div>
                                </td>
                                <td>
                                    <span class="badge {{ $managedUser->isAdmin() ? 'badge-admin' : '' }}">
                                        {{ $managedUser->role }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge {{ $managedUser->isActive() ? 'badge-active' : 'badge-inactive' }}">
                                        {{ $managedUser->isActive() ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td>{{ $managedUser->tasks_count }}</td>
                                <td>{{ $managedUser->tokens_count }}</td>
                                <td class="cell-sub">
                                    {{ $managedUser->last_login_at?->diffForHumans() ?? 'Never' }}
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="{{ route('admin.users.show', $managedUser) }}" class="btn btn-secondary btn-sm">View</a>
                                        <a href="{{ route('admin.users.edit', $managedUser) }}" class="btn btn-secondary btn-sm">Edit</a>
                                        @if ($managedUser->id !== auth()->id())
                                            <form method="POST"
                                                  action="{{ route('admin.users.toggle-status', $managedUser) }}"
                                                  class="inline-form"
                                                  data-confirm="{{ $managedUser->isActive() ? 'Deactivate ' . $managedUser->email . '? Their API tokens and sessions will be revoked.' : 'Activate ' . $managedUser->email . '?' }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn {{ $managedUser->isActive() ? 'btn-danger' : 'btn-success' }} btn-sm">
                                                    {{ $managedUser->isActive() ? 'Deactivate' : 'Activate' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $users->links('admin.partials.pagination') }}
        @endif
    </section>
@endsection
