<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ChapterRequest;
use App\Models\Chapter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;

class ChapterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $chapters = Chapter::query()
            ->whereHas('subject', fn (Builder $query) => $query->where('user_id', $request->user()->id))
            ->with('subject:id,name')
            ->orderBy('subject_id')
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        return response()->json(['data' => $chapters]);
    }

    public function store(ChapterRequest $request): JsonResponse
    {
        $data = $request->validated();
        $subject = $request->user()->subjects()->findOrFail($data['subject_id']);
        $chapter = $subject->chapters()->create(Arr::except($data, 'subject_id'));
        $chapter->refresh();

        return response()->json(['data' => $chapter->load('subject:id,name')], Response::HTTP_CREATED);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return response()->json(['data' => $this->ownedChapter($request, $id)]);
    }

    public function update(ChapterRequest $request, string $id): JsonResponse
    {
        $chapter = $this->ownedChapter($request, $id);
        $data = $request->validated();

        if (isset($data['subject_id'])) {
            $chapter->subject()->associate(
                $request->user()->subjects()->findOrFail($data['subject_id'])
            );
        }

        $chapter->update(Arr::except($data, 'subject_id'));

        return response()->json(['data' => $chapter->load('subject:id,name')]);
    }

    public function destroy(Request $request, string $id): Response
    {
        $this->ownedChapter($request, $id)->delete();

        return response()->noContent();
    }

    private function ownedChapter(Request $request, string $id): Chapter
    {
        return Chapter::query()
            ->whereHas('subject', fn (Builder $query) => $query->where('user_id', $request->user()->id))
            ->with('subject:id,name')
            ->findOrFail($id);
    }
}
