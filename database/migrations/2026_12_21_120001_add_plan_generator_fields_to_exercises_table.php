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
        Schema::table('exercises', function (Blueprint $table) {
            $table->string('equipment', 30)->default('none')->after('muscle_group');
            $table->string('impact_level', 20)->default('low')->after('equipment');
            $table->foreignId('safe_alternative_id')
                ->nullable()
                ->after('impact_level')
                ->constrained('exercises')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->dropConstrainedForeignId('safe_alternative_id');
            $table->dropColumn(['equipment', 'impact_level']);
        });
    }
};
