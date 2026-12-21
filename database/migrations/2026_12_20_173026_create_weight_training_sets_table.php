<?php

use App\Enums\MeasurementUnit;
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
        Schema::create('weight_training_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('exercise_name', 100);
            $table->unsignedSmallInteger('set_number')->default(1);
            $table->unsignedSmallInteger('reps');
            $table->decimal('weight', 8, 2)->default(0);
            $table->string('weight_unit', 10)->default(MeasurementUnit::Kg->value);
            $table->decimal('rpe', 3, 1)->nullable();
            $table->unsignedSmallInteger('rest_seconds')->nullable();
            $table->timestamp('performed_at')->useCurrent();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'performed_at']);
            $table->index(['user_id', 'exercise_name', 'performed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('weight_training_sets');
    }
};
