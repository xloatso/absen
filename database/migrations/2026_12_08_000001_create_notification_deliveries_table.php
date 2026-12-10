<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Additive: preserve existing accounts, attendance and logbooks.
        Schema::table('users', fn (Blueprint $table) => $table->boolean('whatsapp_enabled')->default(false));
        Schema::create('notification_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('event_key', 64)->unique();
            $table->string('channel', 16);
            $table->string('subject');
            $table->text('message')->nullable();
            $table->string('status', 24)->default('pending')->index();
            $table->string('result_code', 64)->nullable();
            $table->string('provider_id')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_deliveries');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('whatsapp_enabled'));
    }
};
