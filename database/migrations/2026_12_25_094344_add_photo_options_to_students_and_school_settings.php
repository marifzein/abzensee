<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('photo_path', 255)->nullable()->after('qr_token');
        });

        Schema::table('school_settings', function (Blueprint $table) {
            $table->boolean('display_show_photo')->default(true)->after('use_track');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('photo_path');
        });

        Schema::table('school_settings', function (Blueprint $table) {
            $table->dropColumn('display_show_photo');
        });
    }
};