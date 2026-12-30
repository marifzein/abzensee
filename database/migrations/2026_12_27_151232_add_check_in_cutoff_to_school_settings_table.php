<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('school_settings', function (Blueprint $table) {
            $table->time('check_in_cutoff')->default('06:45:00')->after('display_show_photo');
            $table->unsignedSmallInteger('late_grace_minutes')->default(0)->after('check_in_cutoff');
        });
    }

    public function down(): void
    {
        Schema::table('school_settings', function (Blueprint $table) {
            $table->dropColumn(['check_in_cutoff', 'late_grace_minutes']);
        });
    }
};