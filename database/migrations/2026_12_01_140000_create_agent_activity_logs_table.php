<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('event_uuid')->unique();
            $table->foreignId('agent_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event', 100);
            $table->string('connectivity', 10)->nullable();
            $table->string('entity_type', 64)->nullable();
            $table->string('entity_uid', 191)->nullable();
            $table->string('device_id', 64)->nullable();
            $table->unsignedBigInteger('sequence')->nullable();
            $table->string('sync_uuid')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamp('received_at');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 1023)->nullable();
            $table->timestamps();

            $table->index(['agent_id', 'device_id', 'sequence']);
            $table->index(['agent_id', 'received_at']);
            $table->index('received_at');
            $table->index(['event', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_activity_logs');
    }
};
