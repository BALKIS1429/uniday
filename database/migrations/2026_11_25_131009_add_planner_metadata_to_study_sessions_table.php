<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('study_sessions', function (Blueprint $table) {
            $table->foreignId('chapter_id')->nullable();
            $table->foreignId('exam_id')->nullable();
            $table->string('origin')->default('manual');
            $table->uuid('generation_id')->nullable();
            $table->timestamp('postponed_at')->nullable();
            $table->timestamp('superseded_at')->nullable();

            $table->index(['user_id', 'origin', 'session_date', 'status']);
            $table->index('chapter_id');
            $table->index('exam_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        throw new RuntimeException('Study-session planner metadata is intentionally forward-only to protect saved schedules.');
    }
};
