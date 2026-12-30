<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminTaskRequest;
use App\Models\AdminAuditLog;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Manages tasks across all users inside the admin portal, including reassignment and completion.
 */
class TaskController extends Controller
{
    /**
     * List tasks with search, status, owner, and overdue filters (resources/views/admin/tasks/index.blade.php).
     */
    public function index(Request $request): View
    {
        $search = (string) $request->query('search', '');
        $status = (string) $request->query('status', '');
        $userId = $request->query('user_id');
        $overdue = $request->boolean('overdue');

        $tasks = Task::query()
            ->with('user:id,name,email')
            ->when($search !== '', fn ($query) => $query->search($search))
            ->when(in_array($status, Task::STATUSES, true), fn ($query) => $query->status($status))
            ->when($userId !== null && $userId !== '', fn ($query) => $query->where('user_id', (int) $userId))
            ->when($overdue, fn ($query) => $query
                ->where('status', '!=', 'completed')
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', today()))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $users = User::orderBy('name')->get(['id', 'name', 'email']);

        return view('admin.tasks.index', [
            'tasks' => $tasks,
            'users' => $users,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'user_id' => $userId ?? '',
                'overdue' => $overdue,
            ],
        ]);
    }

    /**
     * Show the create-task form (resources/views/admin/tasks/create.blade.php).
     */
    public function create(Request $request): View
    {
        $users = User::orderBy('name')->get(['id', 'name', 'email']);

        return view('admin.tasks.create', [
            'users' => $users,
            'selectedUserId' => $request->query('user_id'),
        ]);
    }

    /**
     * Create a new task assigned to the selected owner and record an audit log entry.
     */
    public function store(AdminTaskRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $owner = User::findOrFail($data['user_id']);

        $task = $owner->tasks()->create([
            'title' => trim($data['title']),
            'description' => isset($data['description']) ? trim($data['description']) ?: null : null,
            'status' => $data['status'],
            'due_date' => $data['due_date'] ?: null,
        ]);

        AdminAuditLog::record(
            $request,
            'task.created',
            "Created task \"{$task->title}\" assigned to {$owner->email}.",
            $task,
            ['user_id' => $owner->id, 'status' => $task->status],
        );

        return redirect()
            ->route('admin.tasks.index')
            ->with('success', "Task \"{$task->title}\" created.");
    }

    /**
     * Show the edit-task form (resources/views/admin/tasks/edit.blade.php).
     */
    public function edit(Task $task): View
    {
        $users = User::orderBy('name')->get(['id', 'name', 'email']);

        return view('admin.tasks.edit', [
            'task' => $task,
            'users' => $users,
        ]);
    }

    /**
     * Update task details or reassign ownership and record changed fields in the audit log.
     */
    public function update(AdminTaskRequest $request, Task $task): RedirectResponse
    {
        $data = $request->validated();
        $owner = User::findOrFail($data['user_id']);
        $previousOwnerId = $task->user_id;
        $previousStatus = $task->status;

        $task->fill([
            'title' => trim($data['title']),
            'description' => isset($data['description']) ? trim($data['description']) ?: null : null,
            'status' => $data['status'],
            'due_date' => $data['due_date'] ?: null,
        ]);
        $task->user_id = $owner->id;
        $task->save();

        AdminAuditLog::record(
            $request,
            'task.updated',
            "Updated task \"{$task->title}\".",
            $task,
            [
                'owner_from' => $previousOwnerId,
                'owner_to' => $owner->id,
                'status_from' => $previousStatus,
                'status_to' => $task->status,
            ],
        );

        return redirect()
            ->route('admin.tasks.index')
            ->with('success', "Task \"{$task->title}\" updated.");
    }

    /**
     * Quickly mark a task as completed and record the action in the audit log.
     */
    public function complete(Request $request, Task $task): RedirectResponse
    {
        $task->update(['status' => 'completed']);

        AdminAuditLog::record(
            $request,
            'task.completed',
            "Marked task \"{$task->title}\" as completed.",
            $task,
        );

        return back()->with('success', "Task \"{$task->title}\" marked as completed.");
    }

    /**
     * Delete a task permanently and record the deletion in the audit log.
     */
    public function destroy(Request $request, Task $task): RedirectResponse
    {
        $title = $task->title;
        $id = $task->id;
        $task->delete();

        AdminAuditLog::record(
            $request,
            'task.deleted',
            "Deleted task \"{$title}\" (ID {$id}).",
            null,
            ['deleted_task_id' => $id, 'title' => $title],
        );

        return back()->with('success', "Task \"{$title}\" deleted.");
    }
}
