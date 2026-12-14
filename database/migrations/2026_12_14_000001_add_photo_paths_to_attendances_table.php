<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('foto_clock_in_path')->nullable()->after('ip_clock_out');
            $table->string('foto_clock_out_path')->nullable()->after('foto_clock_in_path');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['foto_clock_in_path', 'foto_clock_out_path']);
        });
    }
};
