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
        Schema::create('plan_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('experience_level', 20);
            $table->string('equipment', 30);
            $table->unsignedTinyInteger('days_per_week');
            $table->timestamps();

            $table->unique(['experience_level', 'equipment', 'days_per_week']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plan_templates');
    }
};
