<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('peserta'); // peserta | mentor | admin
            $table->string('phone')->nullable(); // Format: 628xxxxxxxxxx
            $table->time('jam_masuk_standar')->default('08:00:00');
            $table->time('jam_pulang_standar')->default('17:00:00');
            $table->unsignedInteger('toleransi_menit')->default(15);
            $table->foreignId('mentor_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['mentor_id']);
            $table->dropColumn([
                'role',
                'phone',
                'jam_masuk_standar',
                'jam_pulang_standar',
                'toleransi_menit',
                'mentor_id',
            ]);
        });
    }
};
