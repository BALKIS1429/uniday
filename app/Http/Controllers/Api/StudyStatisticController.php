<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\StudyStatisticResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class StudyStatisticController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $stats = $request->user()->studyStatistics()
            ->orderBy('stat_date', 'desc')
            ->get();

        return response()->json(['data' => StudyStatisticResource::collection($stats)]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $stat = $request->user()->studyStatistics()->findOrFail($id);

        return response()->json(['data' => new StudyStatisticResource($stat)]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'stat_date' => ['required', 'date'],
            'total_study_minutes' => ['sometimes', 'integer', 'min:0'],
            'sessions_count' => ['sometimes', 'integer', 'min:0'],
            'completed_tasks' => ['sometimes', 'integer', 'min:0'],
            'pending_tasks' => ['sometimes', 'integer', 'min:0'],
        ]);

        $this->ensureStatisticDateIsUnique($request, $validated['stat_date']);

        $stat = $request->user()->studyStatistics()->create($validated);
        $stat->refresh();

        return response()->json(['data' => new StudyStatisticResource($stat)], Response::HTTP_CREATED);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $stat = $request->user()->studyStatistics()->findOrFail($id);

        $validated = $request->validate([
            'stat_date' => ['sometimes', 'date'],
            'total_study_minutes' => ['sometimes', 'integer', 'min:0'],
            'sessions_count' => ['sometimes', 'integer', 'min:0'],
            'completed_tasks' => ['sometimes', 'integer', 'min:0'],
            'pending_tasks' => ['sometimes', 'integer', 'min:0'],
        ]);

        if (isset($validated['stat_date'])) {
            $this->ensureStatisticDateIsUnique($request, $validated['stat_date'], $stat->getKey());
        }

        $stat->update($validated);

        return response()->json(['data' => new StudyStatisticResource($stat)]);
    }

    private function ensureStatisticDateIsUnique(
        Request $request,
        string $date,
        ?int $ignoreId = null
    ): void {
        $query = $request->user()->studyStatistics()->whereDate('stat_date', $date);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'stat_date' => 'Une statistique existe déjà pour cette date.',
            ]);
        }
    }

    public function destroy(Request $request, string $id): Response
    {
        $request->user()->studyStatistics()->findOrFail($id)->delete();

        return response()->noContent();
    }
}
