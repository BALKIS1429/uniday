<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\StudyStatisticResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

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
        $stat = $request->user()->studyStatistics()->create($request->all());

        return response()->json(['data' => new StudyStatisticResource($stat)], Response::HTTP_CREATED);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $stat = $request->user()->studyStatistics()->findOrFail($id);
        $stat->update($request->all());

        return response()->json(['data' => new StudyStatisticResource($stat)]);
    }

    public function destroy(Request $request, string $id): Response
    {
        $request->user()->studyStatistics()->findOrFail($id)->delete();

        return response()->noContent();
    }
}
