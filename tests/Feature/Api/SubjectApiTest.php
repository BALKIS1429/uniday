<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SubjectApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate');

        $connection = DB::connection();
        $connection->beginTransaction();

        $this->beforeApplicationDestroyed(fn () => $connection->rollBack());
    }

    public function test_unauthenticated_requests_receive_401(): void
    {
        $this->getJson('/api/subjects')->assertUnauthorized();
        $this->postJson('/api/subjects', ['name' => 'Mathématiques'])->assertUnauthorized();
    }

    public function test_valid_sanctum_bearer_token_authenticates_request(): void
    {
        $user = User::factory()->create();
        $user->subjects()->create(['name' => 'Histoire']);
        $token = $user->createToken('subject-api-test')->plainTextToken;

        $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->getJson('/api/subjects')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Histoire');
    }

    public function test_list_returns_only_subjects_owned_by_the_authenticated_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $user->subjects()->create(['name' => 'Mathématiques']);
        $otherUser->subjects()->create(['name' => 'Matière privée']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/subjects');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Mathématiques')
            ->assertJsonMissing(['name' => 'Matière privée']);
    }

    public function test_show_returns_a_subject_owned_by_the_authenticated_user(): void
    {
        $user = User::factory()->create();
        $subject = $user->subjects()->create(['name' => 'Physique']);
        Sanctum::actingAs($user);

        $this->getJson('/api/subjects/'.$subject->id)
            ->assertOk()
            ->assertJsonPath('data.id', $subject->id)
            ->assertJsonPath('data.name', 'Physique');
    }

    public function test_create_assigns_subject_to_authenticated_user_and_ignores_client_user_id(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/subjects', [
            'name' => 'Biologie',
            'description' => 'Cours du semestre',
            'color' => '#7357D8',
            'user_id' => $otherUser->id,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Biologie')
            ->assertJsonPath('data.description', 'Cours du semestre')
            ->assertJsonPath('data.difficulty', 'medium')
            ->assertJsonMissingPath('data.user_id');

        $this->assertDatabaseHas('subjects', [
            'id' => $response->json('data.id'),
            'user_id' => $user->id,
            'name' => 'Biologie',
        ]);
        $this->assertDatabaseMissing('subjects', [
            'id' => $response->json('data.id'),
            'user_id' => $otherUser->id,
        ]);
    }

    public function test_update_changes_subject_and_does_not_allow_changing_its_owner(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $subject = $user->subjects()->create(['name' => 'Ancien nom']);
        Sanctum::actingAs($user);

        $this->putJson('/api/subjects/'.$subject->id, [
            'name' => 'Nouveau nom',
            'user_id' => $otherUser->id,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Nouveau nom');

        $this->assertDatabaseHas('subjects', [
            'id' => $subject->id,
            'user_id' => $user->id,
            'name' => 'Nouveau nom',
        ]);
    }

    public function test_patch_updates_subject_without_requiring_name(): void
    {
        $user = User::factory()->create();
        $subject = $user->subjects()->create([
            'name' => 'Chimie',
            'description' => 'Description initiale',
        ]);
        Sanctum::actingAs($user);

        $this->patchJson('/api/subjects/'.$subject->id, [
            'description' => 'Description modifiée',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Chimie')
            ->assertJsonPath('data.description', 'Description modifiée');
    }

    public function test_delete_returns_204_and_removes_owned_subject(): void
    {
        $user = User::factory()->create();
        $subject = $user->subjects()->create(['name' => 'À supprimer']);
        Sanctum::actingAs($user);

        $this->deleteJson('/api/subjects/'.$subject->id)->assertNoContent();

        $this->assertDatabaseMissing('subjects', ['id' => $subject->id]);
    }

    public function test_other_users_subject_cannot_be_read_updated_or_deleted(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $subject = $otherUser->subjects()->create(['name' => 'Privée']);
        Sanctum::actingAs($user);

        $this->getJson('/api/subjects/'.$subject->id)->assertNotFound();
        $this->putJson('/api/subjects/'.$subject->id, ['name' => 'Tentative'])->assertNotFound();
        $this->deleteJson('/api/subjects/'.$subject->id)->assertNotFound();

        $this->assertDatabaseHas('subjects', [
            'id' => $subject->id,
            'user_id' => $otherUser->id,
            'name' => 'Privée',
        ]);
    }

    public function test_create_requires_a_subject_name(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/subjects', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name'])
            ->assertJsonPath('errors.name.0', 'Le nom de la matière est obligatoire.');
    }

    public function test_create_rejects_invalid_subject_field_types_and_name_length(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/subjects', [
            'name' => str_repeat('a', 256),
            'description' => ['not', 'a', 'string'],
            'color' => ['not', 'a', 'string'],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'description', 'color']);
    }
}
