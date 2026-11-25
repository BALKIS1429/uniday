<?php

namespace Tests\Feature\Tasks;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TaskPageControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate');

        $connection = DB::connection();
        $connection->beginTransaction();

        $this->beforeApplicationDestroyed(fn () => $connection->rollBack());
    }

    public function test_guest_is_redirected_to_login_from_the_tasks_page(): void
    {
        $this->get(route('tasks.page'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_sees_the_tasks_interface_and_navigation_link(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('tasks.page'))
            ->assertOk()
            ->assertViewIs('tasks.index')
            ->assertSee('Vos devoirs')
            ->assertSee('Ajouter un devoir')
            ->assertSee('<option value="low">Basse</option>', false)
            ->assertSee('<option value="medium" selected>Moyenne</option>', false)
            ->assertSee('<option value="high">Haute</option>', false)
            ->assertSee('<option value="completed">Terminée</option>', false)
            ->assertSee('<button class="btn btn-primary" type="submit" id="saveTaskButton">Ajouter</button>', false)
            ->assertSee('Rechercher un titre')
            ->assertSee('Tri par date limite')
            ->assertSee(route('tasks.page'))
            ->assertSee('/api/tasks')
            ->assertSee('/api/subjects')
            ->assertSee(route('logout'));
    }
}
