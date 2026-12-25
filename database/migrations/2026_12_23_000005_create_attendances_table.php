<?php

use App\Enums\AttendanceSource;
use App\Enums\AttendanceStatus;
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
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')
                ->constrained('students')
                ->cascadeOnDelete();
            $table->foreignId('classroom_id')
                ->constrained('classrooms')
                ->cascadeOnDelete();
            $table->foreignId('gate_id')
                ->nullable()
                ->constrained('gates')
                ->nullOnDelete();
            $table->foreignId('recorded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->date('attendance_date');
            $table->dateTime('scanned_at')->nullable();
            $table->enum('status', array_column(AttendanceStatus::cases(), 'value'));
            $table->enum('source', array_column(AttendanceSource::cases(), 'value'));
            $table->uuid('client_event_id')->nullable()->unique();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'attendance_date'], 'attendances_student_date_unique');
            $table->index(['classroom_id', 'attendance_date'], 'attendances_classroom_date_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
