<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_statistics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('stat_date');
            $table->unsignedInteger('total_study_minutes')->default(0);
            $table->unsignedInteger('sessions_count')->default(0);
            $table->unsignedInteger('completed_tasks')->default(0);
            $table->unsignedInteger('pending_tasks')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'stat_date']);
            $table->index(['user_id', 'stat_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_statistics');
    }
};
