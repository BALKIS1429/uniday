<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StudySessionRequest;
use App\Http\Resources\StudySessionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class StudySessionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $sessions = $request->user()->studySessions()
            ->whereNull('superseded_at')
            ->with(['subject', 'chapter', 'exam'])
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->get();

        return response()->json(['data' => StudySessionResource::collection($sessions)]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StudySessionRequest $request): JsonResponse
    {
        $session = $request->user()->studySessions()->create(
            array_merge(['status' => 'planned', 'origin' => 'manual'], $request->validated())
        );

        return response()->json(['data' => new StudySessionResource($session->load(['subject', 'chapter', 'exam']))], Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $session = $request->user()->studySessions()
            ->whereNull('superseded_at')
            ->with(['subject', 'chapter', 'exam'])
            ->findOrFail($id);

        return response()->json(['data' => new StudySessionResource($session)]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(StudySessionRequest $request, string $id): JsonResponse
    {
        $session = $request->user()->studySessions()->whereNull('superseded_at')->findOrFail($id);

        if ($session->status === 'completed') {
            return response()->json(['message' => 'Une séance terminée ne peut plus être modifiée.'], Response::HTTP_CONFLICT);
        }

        $session->update($request->validated());

        return response()->json(['data' => new StudySessionResource($session->load(['subject', 'chapter', 'exam']))]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, string $id): JsonResponse|Response
    {
        $session = $request->user()->studySessions()->findOrFail($id);

        if ($session->status === 'completed' || $session->superseded_at !== null) {
            return response()->json(['message' => 'Cette séance appartient à l’historique et ne peut pas être supprimée.'], Response::HTTP_CONFLICT);
        }

        $session->delete();

        return response()->noContent();
    }

    public function postpone(Request $request, string $studySession): JsonResponse
    {
        $session = $request->user()->studySessions()
            ->whereNull('superseded_at')
            ->findOrFail($studySession);

        if ($session->status !== 'planned') {
            return response()->json(['message' => 'Seule une séance planifiée peut être reportée.'], Response::HTTP_CONFLICT);
        }

        $session->update(['postponed_at' => now()]);

        return response()->json(['data' => new StudySessionResource($session->load(['subject', 'chapter', 'exam']))]);
    }
}
