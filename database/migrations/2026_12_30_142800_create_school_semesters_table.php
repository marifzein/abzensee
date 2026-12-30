<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_semesters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')
                ->constrained('academic_years')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('term'); // 1 = Ganjil, 2 = Genap
            $table->string('name', 30)->nullable(); // opsional: Ganjil / Genap
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_active')->default(false)->index();
            $table->boolean('is_locked')->default(false)->index();
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();

            $table->unique(['academic_year_id', 'term']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_semesters');
    }
};