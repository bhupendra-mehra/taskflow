<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

/**
 * API controller for tasks.
 *
 * Every method is scoped to the logged-in user. Users can only read or change
 * their own tasks; the policy enforces this on each method that receives a Task.
 */
class TaskController extends Controller
{
    /**
     * DEFAULT resource method: list the user's tasks.
     * Supports an optional ?status= filter and pagination.
     * Route: GET /api/tasks
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $tasks = $request->user()
            ->tasks()
            ->when($request->query('status'), fn ($query, $status) => $query->status($status))
            ->latest()
            ->paginate(10);

        return TaskResource::collection($tasks);
    }

    /**
     * DEFAULT resource method: create a task for the logged-in user.
     * Route: POST /api/tasks
     */
    public function store(StoreTaskRequest $request): JsonResponse
    {
        $task = $request->user()->tasks()->create($request->validated());

        return (new TaskResource($task))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * DEFAULT resource method: return a single task.
     * Route: GET /api/tasks/{task}
     */
    public function show(Task $task): TaskResource
    {
        $this->authorize('view', $task);

        return new TaskResource($task);
    }

    /**
     * DEFAULT resource method: update a task.
     * Route: PUT/PATCH /api/tasks/{task}
     */
    public function update(UpdateTaskRequest $request, Task $task): TaskResource
    {
        $this->authorize('update', $task);

        $task->update($request->validated());

        return new TaskResource($task);
    }

    /**
     * DEFAULT resource method: delete a task.
     * Route: DELETE /api/tasks/{task}
     */
    public function destroy(Task $task): \Illuminate\Http\Response
    {
        $this->authorize('delete', $task);

        $task->delete();

        return response()->noContent();
    }

    /**
     * CUSTOM method: mark a task as completed.
     * A small action with its own route, rather than a full update call.
     * Route: PATCH /api/tasks/{task}/complete
     */
    public function complete(Task $task): TaskResource
    {
        $this->authorize('update', $task);

        $task->update(['status' => 'completed']);

        return new TaskResource($task);
    }
}

