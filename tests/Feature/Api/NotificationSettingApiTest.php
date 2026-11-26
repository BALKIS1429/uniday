<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationSettingApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate');

        $connection = DB::connection();
        $connection->beginTransaction();

        $this->beforeApplicationDestroyed(fn () => $connection->rollBack());
    }

    public function test_show_creates_default_settings_for_the_authenticated_user(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/notification-settings')
            ->assertOk()
            ->assertJsonPath('data.notifications_enabled', true)
            ->assertJsonPath('data.exam_reminder', true);

        $this->assertDatabaseHas('notification_settings', [
            'user_id' => $user->id,
            'notifications_enabled' => true,
        ]);
    }

    public function test_update_only_changes_the_submitted_preferences(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/notification-settings', [
            'exam_reminder' => false,
        ])->assertOk()
            ->assertJsonPath('data.exam_reminder', false)
            ->assertJsonPath('data.notifications_enabled', true);
    }

    public function test_destroy_removes_only_the_authenticated_users_settings(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $user->notificationSetting()->create(['exam_reminder' => false]);
        $otherUser->notificationSetting()->create(['exam_reminder' => false]);
        Sanctum::actingAs($user);

        $this->deleteJson('/api/notification-settings')->assertNoContent();

        $this->assertDatabaseMissing('notification_settings', ['user_id' => $user->id]);
        $this->assertDatabaseHas('notification_settings', ['user_id' => $otherUser->id]);
    }
}
