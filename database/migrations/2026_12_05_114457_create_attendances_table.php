<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('tanggal');
            $table->time('clock_in')->nullable();
            $table->time('clock_out')->nullable();
            $table->string('status')->default('alpha'); // tepat_waktu | terlambat | izin | sakit | alpha
            $table->integer('menit_terlambat')->default(0);
            $table->integer('durasi_kerja_menit')->nullable();
            $table->string('keterangan_izin')->nullable();
            $table->string('bukti_izin_path')->nullable();
            $table->string('status_izin')->nullable(); // pending | approved | rejected
            $table->text('catatan_mentor')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('ip_clock_in')->nullable();
            $table->string('ip_clock_out')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
