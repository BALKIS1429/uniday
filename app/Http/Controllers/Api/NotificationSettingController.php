<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationSettingResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NotificationSettingController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $setting = $request->user()->notificationSetting;

        if ($setting === null) {
            $setting = $request->user()->notificationSetting()->create([
                'exam_reminder' => true,
                'assignment_reminder' => true,
                'overdue_reminder' => true,
                'study_session_reminder' => true,
                'daily_planning_reminder' => true,
                'notifications_enabled' => true,
            ]);
        }

        return response()->json(['data' => new NotificationSettingResource($setting)]);
    }

    public function update(Request $request): JsonResponse
    {
        $setting = $request->user()->notificationSetting;

        if ($setting === null) {
            $setting = $request->user()->notificationSetting()->create([]);
            $setting->refresh();
        }

        $setting->update($request->validate([
            'exam_reminder' => 'sometimes|boolean',
            'assignment_reminder' => 'sometimes|boolean',
            'overdue_reminder' => 'sometimes|boolean',
            'study_session_reminder' => 'sometimes|boolean',
            'daily_planning_reminder' => 'sometimes|boolean',
            'notifications_enabled' => 'sometimes|boolean',
        ]));

        return response()->json(['data' => new NotificationSettingResource($setting)]);
    }

    public function destroy(Request $request): Response
    {
        $request->user()->notificationSetting?->delete();

        return response()->noContent();
    }
}
