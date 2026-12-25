<?php

use App\Enums\SchoolLevel;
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
        Schema::create('school_settings', function (Blueprint $table) {
            $table->id();
            $table->string('school_name')->default('Madrasah Ibtidaiyah Negeri');
            $table->string('level', 24)->default(SchoolLevel::MiSd->value);
            $table->boolean('use_track')->default(false);
            $table->timestamps();
        });

        DB::table('school_settings')->insert([
            'school_name' => 'Madrasah Ibtidaiyah Negeri',
            'level' => SchoolLevel::MiSd->value,
            'use_track' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('school_settings');
    }
};
