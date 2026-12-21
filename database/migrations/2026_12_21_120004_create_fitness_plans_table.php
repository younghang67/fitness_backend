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
        Schema::create('fitness_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('plan_template_id')->nullable()->constrained('plan_templates')->nullOnDelete();
            $table->string('name', 120);
            $table->string('experience_level', 20);
            $table->string('equipment', 30);
            $table->string('free_time', 20);
            $table->unsignedTinyInteger('days_per_week');
            $table->decimal('bmi', 5, 2);
            $table->boolean('needs_low_impact')->default(false);
            $table->unsignedInteger('bmr');
            $table->unsignedInteger('tdee');
            $table->unsignedInteger('target_calories');
            $table->unsignedInteger('protein_grams');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fitness_plans');
    }
};
