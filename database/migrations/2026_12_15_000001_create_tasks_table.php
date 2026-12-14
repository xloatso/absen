<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // peserta penerima tugas
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete(); // mentor pembuat
            $table->string('judul');
            $table->text('deskripsi')->nullable();
            $table->date('tenggat')->nullable();
            $table->string('status', 20)->default('todo'); // todo | in_progress | submitted | revision | approved
            $table->text('catatan_pengumpulan')->nullable();
            $table->string('lampiran_path')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->text('catatan_mentor')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('created_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
