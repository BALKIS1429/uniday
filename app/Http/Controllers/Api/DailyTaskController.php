<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\DailyTaskRequest;
use App\Http\Resources\DailyTaskResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DailyTaskController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tasks = $request->user()->dailyTasks()
            ->orderBy('task_date')
            ->orderBy('id')
            ->get();

        return response()->json(['data' => DailyTaskResource::collection($tasks)]);
    }

    public function store(DailyTaskRequest $request): JsonResponse
    {
        $task = $request->user()->dailyTasks()->create(array_merge([
            'priority' => 'medium',
            'is_completed' => false,
        ], $request->validated()));

        return response()->json(['data' => new DailyTaskResource($task)], Response::HTTP_CREATED);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $task = $request->user()->dailyTasks()->findOrFail($id);

        return response()->json(['data' => new DailyTaskResource($task)]);
    }

    public function update(DailyTaskRequest $request, string $id): JsonResponse
    {
        $task = $request->user()->dailyTasks()->findOrFail($id);
        $task->update($request->validated());

        return response()->json(['data' => new DailyTaskResource($task)]);
    }

    public function destroy(Request $request, string $id): Response
    {
        $request->user()->dailyTasks()->findOrFail($id)->delete();

        return response()->noContent();
    }
}
