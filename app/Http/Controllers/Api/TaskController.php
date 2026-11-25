<?php

namespace App\Http\Controllers\Api;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\TaskRequest;
use App\Http\Resources\TaskResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class TaskController extends Controller
{
    public function index(TaskRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $query = $request->user()->tasks();

        if (isset($filters['subject_id'])) {
            $query->where('subject_id', $filters['subject_id']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        if (isset($filters['due_date'])) {
            $query->whereDate('due_date', $filters['due_date']);
        }

        if (isset($filters['search']) && $filters['search'] !== '') {
            $query->whereLike('title', '%'.$filters['search'].'%');
        }

        $dueDateOrder = $filters['due_date_order'] ?? 'asc';

        return TaskResource::collection(
            $query->orderBy('due_date', $dueDateOrder)->orderBy('id', $dueDateOrder)->get(),
        );
    }

    public function store(TaskRequest $request): JsonResponse
    {
        $attributes = array_merge([
            'priority' => TaskPriority::Medium->value,
            'status' => TaskStatus::Pending->value,
        ], $request->validated());

        $task = $request->user()->tasks()->create($attributes);

        return (new TaskResource($task))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Request $request, string $id): TaskResource
    {
        $task = $request->user()->tasks()->findOrFail($id);

        return new TaskResource($task);
    }

    public function update(TaskRequest $request, string $id): TaskResource
    {
        $task = $request->user()->tasks()->findOrFail($id);
        $task->update($request->validated());

        return new TaskResource($task);
    }

    public function destroy(Request $request, string $id): Response
    {
        $request->user()->tasks()->findOrFail($id)->delete();

        return response()->noContent();
    }
}
