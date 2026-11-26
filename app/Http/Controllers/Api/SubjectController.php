<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SubjectRequest;
use App\Http\Resources\SubjectResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class SubjectController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $subjects = $request->user()->subjects()
            ->with('chapters')
            ->withCount('chapters')
            ->orderBy('name')
            ->get();

        return SubjectResource::collection($subjects);
    }

    public function store(SubjectRequest $request): JsonResponse
    {
        $subject = $request->user()->subjects()->create($request->validated());
        $subject->refresh();

        return (new SubjectResource($subject))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Request $request, string $id): SubjectResource
    {
        $subject = $request->user()->subjects()->with('chapters')->withCount('chapters')->findOrFail($id);

        return new SubjectResource($subject);
    }

    public function update(SubjectRequest $request, string $id): SubjectResource
    {
        $subject = $request->user()->subjects()->findOrFail($id);
        $subject->update($request->validated());

        return new SubjectResource($subject->load('chapters')->loadCount('chapters'));
    }

    public function destroy(Request $request, string $id): Response
    {
        $request->user()->subjects()->findOrFail($id)->delete();

        return response()->noContent();
    }
}
