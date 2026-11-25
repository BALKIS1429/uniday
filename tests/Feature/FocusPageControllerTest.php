<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FocusPageControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate');

        $connection = DB::connection();
        $connection->beginTransaction();

        $this->beforeApplicationDestroyed(fn () => $connection->rollBack());
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('focus.page'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_sees_focus_timer_interface(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('focus.page'))
            ->assertOk()
            ->assertViewIs('focus.index')
            ->assertSee('Focus Mode')
            ->assertSee('25:00')
            ->assertSee('Démarrer');
    }
}
