<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;

class WeatherController extends Controller
{
    public function show(): JsonResponse
    {
        $latitude = 36.8065;
        $longitude = 10.1815;

        $response = Http::timeout(5)
            ->acceptJson()
            ->get('https://api.open-meteo.com/v1/forecast', [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'current' => 'temperature_2m,weather_code',
                'timezone' => 'Africa/Tunis',
            ]);

        if (! $response->successful()) {
            return response()->json([
                'message' => 'La météo est momentanément indisponible.',
            ], 503);
        }

        $payload = $response->json();

        if (! is_array($payload) || ! isset($payload['current']['temperature_2m'])) {
            return response()->json([
                'message' => 'Les données météo sont indisponibles.',
            ], 502);
        }

        return response()->json([
            'data' => [
                'city' => 'Tunis',
                'temperature' => (float) $payload['current']['temperature_2m'],
                'weather_code' => (int) ($payload['current']['weather_code'] ?? 0),
            ],
        ]);
    }
}
