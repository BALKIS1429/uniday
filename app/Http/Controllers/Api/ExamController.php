<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ExamRequest;
use App\Http\Resources\ExamResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ExamController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $exams = $request->user()->exams()
            ->with('subject:id,name')
            ->orderBy('exam_date')
            ->orderBy('exam_time')
            ->orderBy('id')
            ->get();

        return response()->json(['data' => ExamResource::collection($exams)]);
    }

    public function store(ExamRequest $request): JsonResponse
    {
        $data = $request->validated();
        $request->user()->subjects()->findOrFail($data['subject_id']);
        $exam = $request->user()->exams()->create($data);

        return response()->json(['data' => new ExamResource($exam->load('subject:id,name'))], Response::HTTP_CREATED);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $exam = $request->user()->exams()->with('subject:id,name')->findOrFail($id);

        return response()->json(['data' => new ExamResource($exam)]);
    }

    public function update(ExamRequest $request, string $id): JsonResponse
    {
        $exam = $request->user()->exams()->findOrFail($id);
        $data = $request->validated();
        $exam->update($data);

        return response()->json(['data' => new ExamResource($exam->load('subject:id,name'))]);
    }

    public function destroy(Request $request, string $id): Response
    {
        $request->user()->exams()->findOrFail($id)->delete();

        return response()->noContent();
    }
}
