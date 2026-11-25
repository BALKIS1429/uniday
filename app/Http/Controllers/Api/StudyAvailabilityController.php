<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StudyAvailabilityRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class StudyAvailabilityController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $availability = $request->user()->studyAvailabilities()
            ->orderBy('weekday')
            ->orderBy('start_time')
            ->get();

        return response()->json(['data' => $availability]);
    }

    public function store(StudyAvailabilityRequest $request): JsonResponse
    {
        $availability = $request->user()->studyAvailabilities()->create($request->validated());

        return response()->json(['data' => $availability], Response::HTTP_CREATED);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $availability = $request->user()->studyAvailabilities()->findOrFail($id);

        return response()->json(['data' => $availability]);
    }

    public function update(StudyAvailabilityRequest $request, string $id): JsonResponse
    {
        $availability = $request->user()->studyAvailabilities()->findOrFail($id);
        $availability->update($request->validated());

        return response()->json(['data' => $availability]);
    }

    public function destroy(Request $request, string $id): Response
    {
        $request->user()->studyAvailabilities()->findOrFail($id)->delete();

        return response()->noContent();
    }
}
