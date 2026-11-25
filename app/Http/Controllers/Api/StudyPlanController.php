<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StudyPlanGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudyPlanController extends Controller
{
    public function generate(Request $request, StudyPlanGenerator $generator): JsonResponse
    {
        return response()->json([
            'data' => $generator->generate($request->user()),
        ]);
    }

    public function reorganize(Request $request, StudyPlanGenerator $generator): JsonResponse
    {
        return response()->json([
            'data' => $generator->generate($request->user(), true),
        ]);
    }
}
