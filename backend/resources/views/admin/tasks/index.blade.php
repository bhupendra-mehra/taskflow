@extends('admin.layouts.admin')

@section('title', 'Tasks')

@section('content')
    <div class="page-header">
        <div>
            <h2>Tasks</h2>
            <p>View, filter, reassign, and manage tasks across all users.</p>
        </div>
        <a href="{{ route('admin.tasks.create') }}" class="btn">New Task</a>
    </div>

    <section class="card">
        <form method="GET" action="{{ route('admin.tasks.index') }}" class="filter-bar">
            <div class="filter-field">
                <label for="search">Search</label>
                <input id="search" type="search" name="search" value="{{ $filters['search'] }}" placeholder="Title or description...">
            </div>

            <div class="filter-field compact">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">All statuses</option>
                    <option value="pending" @selected($filters['status'] === 'pending')>Pending</option>
                    <option value="in_progress" @selected($filters['status'] === 'in_progress')>In progress</option>
                    <option value="completed" @selected($filters['status'] === 'completed')>Completed</option>
                </select>
            </div>

            <div class="filter-field compact">
                <label for="user_id">Owner</label>
                <select id="user_id" name="user_id">
                    <option value="">All users</option>
                    @foreach ($users as $owner)
                        <option value="{{ $owner->id }}" @selected((string) $filters['user_id'] === (string) $owner->id)>
                            {{ $owner->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="filter-field compact" style="padding-bottom: 8px;">
                <label class="checkbox-row">
                    <input type="checkbox" name="overdue" value="1" @checked($filters['overdue'])>
                    <span>Overdue only</span>
                </label>
            </div>

            <div class="table-actions">
                <button type="submit" class="btn">Filter</button>
                @if ($filters['search'] !== '' || $filters['status'] !== '' || $filters['user_id'] !== '' || $filters['overdue'])
                    <a href="{{ route('admin.tasks.index') }}" class="btn btn-secondary">Reset</a>
                @endif
            </div>
        </form>

        @if ($tasks->isEmpty())
            <div class="empty-state">No tasks matched your filters.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Task</th>
                            <th>Owner</th>
                            <th>Status</th>
                            <th>Due Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tasks as $task)
                            @php
                                $isOverdue = $task->status !== 'completed'
                                    && $task->due_date
                                    && $task->due_date->isBefore(today());
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('admin.tasks.edit', $task) }}" class="cell-primary">{{ $task->title }}</a>
                                    @if ($task->description)
                                        <div class="cell-sub">{{ \Illuminate\Support\Str::limit($task->description, 70) }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if ($task->user)
                                        <a href="{{ route('admin.users.show', $task->user) }}">{{ $task->user->name }}</a>
                                        <div class="cell-sub">{{ $task->user->email }}</div>
                                    @else
                                        <span class="text-muted">Unassigned</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge badge-{{ $task->status }}">{{ str_replace('_', ' ', $task->status) }}</span>
                                    @if ($isOverdue)
                                        <span class="badge badge-danger">Overdue</span>
                                    @endif
                                </td>
                                <td class="cell-sub {{ $isOverdue ? 'text-danger' : '' }}">
                                    {{ $task->due_date?->toDateString() ?? 'Not set' }}
                                </td>
                                <td>
                                    <div class="table-actions">
                                        @if ($task->status !== 'completed')
                                            <form method="POST" action="{{ route('admin.tasks.complete', $task) }}" class="inline-form">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-success btn-sm">Complete</button>
                                            </form>
                                        @endif
                                        <a href="{{ route('admin.tasks.edit', $task) }}" class="btn btn-secondary btn-sm">Edit</a>
                                        <form method="POST"
                                              action="{{ route('admin.tasks.destroy', $task) }}"
                                              class="inline-form"
                                              data-confirm="Delete task &quot;{{ $task->title }}&quot;?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $tasks->links('admin.partials.pagination') }}
        @endif
    </section>
@endsection
