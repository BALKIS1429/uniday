<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            $table->string('difficulty')->default('medium');
            $table->text('notes')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('subjects')->where('difficulty', '!=', 'medium')->orWhereNotNull('notes')->exists()) {
            throw new RuntimeException('Planner metadata contains user data; use a forward migration instead of rolling it back.');
        }

        Schema::table('subjects', function (Blueprint $table) {
            $table->dropColumn(['difficulty', 'notes']);
        });
    }
};
