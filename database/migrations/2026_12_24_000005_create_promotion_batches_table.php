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
        Schema::create('promotion_batches', function (Blueprint $table) {
            $table->id();
            $table->string('mode', 24)->index(); // auto_grade, random_cohort, manual_pull
            $table->string('status', 24)->default('draft')->index(); // draft, finalized, rolled_back
            $table->string('school_year', 20)->nullable();
            $table->unsignedTinyInteger('source_grade')->nullable();
            $table->foreignId('target_classroom_id')
                ->nullable()
                ->constrained('classrooms')
                ->nullOnDelete();
            $table->string('track', 40)->nullable();
            $table->foreignId('created_by')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('finalized_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->foreignId('rolled_back_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('rolled_back_at')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('promotion_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_batch_id')
                ->constrained('promotion_batches')
                ->cascadeOnDelete();
            $table->foreignId('student_id')
                ->constrained('students')
                ->cascadeOnDelete();
            $table->foreignId('from_classroom_id')
                ->constrained('classrooms')
                ->cascadeOnDelete();
            $table->foreignId('to_classroom_id')
                ->nullable()
                ->constrained('classrooms')
                ->nullOnDelete();
            $table->string('from_status', 24);
            $table->string('to_status', 24);
            $table->timestamps();

            $table->unique(['promotion_batch_id', 'student_id'], 'promotion_items_batch_student_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('promotion_items');
        Schema::dropIfExists('promotion_batches');
    }
};
