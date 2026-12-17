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
        Schema::create('user_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('title', 120);
            $table->string('exercise_name', 100)->nullable();
            $table->string('direction', 20);
            $table->decimal('start_value', 8, 2);
            $table->decimal('current_value', 8, 2);
            $table->decimal('target_value', 8, 2);
            $table->string('unit', 20);
            $table->string('status', 20)->default('active');
            $table->date('target_date')->nullable();
            $table->timestamp('achieved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'type', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_goals');
    }
};
