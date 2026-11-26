<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StudyPlanGenerator;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class StudyPlanController extends Controller
{
    public function generate(Request $request, StudyPlanGenerator $generator): JsonResponse
    {
        return $this->respond(
            fn (): array => $generator->generate($request->user())
        );
    }

    public function reorganize(Request $request, StudyPlanGenerator $generator): JsonResponse
    {
        return $this->respond(
            fn (): array => $generator->generate($request->user(), true)
        );
    }

    /**
     * @param callable(): array<string, mixed> $generate
     */
    private function respond(callable $generate): JsonResponse
    {
        try {
            return response()->json(['data' => $generate()]);
        } catch (LockTimeoutException) {
            return response()->json([
                'message' => 'Une génération du planning est déjà en cours. Réessayez dans quelques instants.',
            ], Response::HTTP_CONFLICT);
        }
    }
}
