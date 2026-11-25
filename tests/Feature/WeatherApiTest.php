<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WeatherApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate');

        $connection = DB::connection();
        $connection->beginTransaction();

        $this->beforeApplicationDestroyed(fn () => $connection->rollBack());
    }

    public function test_authenticated_user_receives_weather_data(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://api.open-meteo.com/v1/forecast*' => Http::response([
                'current' => [
                    'temperature_2m' => 24.7,
                    'weather_code' => 1,
                ],
            ], 200),
        ]);

        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/weather')
            ->assertOk()
            ->assertJsonPath('data.city', 'Tunis')
            ->assertJsonPath('data.temperature', 24.7)
            ->assertJsonPath('data.weather_code', 1);
    }

    public function test_external_weather_failure_returns_503(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://api.open-meteo.com/v1/forecast*' => Http::response([], 503),
        ]);

        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/weather')
            ->assertServiceUnavailable()
            ->assertJsonPath('message', 'La météo est momentanément indisponible.');
    }

    public function test_guest_cannot_fetch_weather(): void
    {
        $this->getJson('/api/weather')
            ->assertUnauthorized();
    }
}
