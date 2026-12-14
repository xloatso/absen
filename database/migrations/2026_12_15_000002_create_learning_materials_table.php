<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete(); // mentor pemilik materi
            $table->string('judul');
            $table->text('deskripsi')->nullable();
            $table->string('kategori', 80)->nullable();
            $table->string('jenis', 10); // link | file | text
            $table->string('url', 2048)->nullable();
            $table->string('file_path')->nullable();
            $table->text('konten')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();

            $table->index(['created_by', 'is_published']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_materials');
    }
};
