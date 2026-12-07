<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GlobalSearchFeatureTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $connection = DB::connection();
        $connection->beginTransaction();
        $this->beforeApplicationDestroyed(fn () => $connection->rollBack());
    }

    public function test_search_returns_only_the_authenticated_users_results(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $subject = $user->subjects()->create(['name' => 'Mathématiques']);
        $otherSubject = $otherUser->subjects()->create(['name' => 'Mathématiques privées']);
        $user->tasks()->create([
            'subject_id' => $subject->id,
            'title' => 'Révision mathématique',
            'due_date' => '2026-12-20',
            'status' => 'pending',
        ]);
        $otherUser->tasks()->create([
            'subject_id' => $otherSubject->id,
            'title' => 'Révision mathématique privée',
            'due_date' => '2026-12-20',
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->get(route('search', ['q' => 'mathématique']))
            ->assertOk()
            ->assertSee('Mathématiques')
            ->assertSee('Révision mathématique')
            ->assertDontSee('privée');
    }

    public function test_api_search_requires_authentication_and_isolates_results(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $subject = $user->subjects()->create(['name' => 'Physique']);
        $otherSubject = $otherUser->subjects()->create(['name' => 'Physique privée']);
        $user->subjects()->whereKey($subject->id)->first();
        $otherUser->subjects()->whereKey($otherSubject->id)->first();

        $this->getJson('/api/search?q=physique')->assertUnauthorized();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/search?q=physique')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Physique'])
            ->assertJsonMissing(['name' => 'Physique privée']);
    }
}
