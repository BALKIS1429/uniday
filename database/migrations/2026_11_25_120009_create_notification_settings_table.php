<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('exam_reminder')->default(true);
            $table->boolean('assignment_reminder')->default(true);
            $table->boolean('overdue_reminder')->default(true);
            $table->boolean('study_session_reminder')->default(true);
            $table->boolean('daily_planning_reminder')->default(true);
            $table->boolean('notifications_enabled')->default(true);
            $table->timestamps();

            $table->unique(['user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_settings');
    }
};
