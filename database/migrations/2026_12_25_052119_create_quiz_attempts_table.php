<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->string('player_name');

            $table->string('device_token_hash', 64);
            $table->string('fingerprint_hash', 64);
            $table->string('ip_hash', 64);
            $table->string('user_agent_hash', 64);

            $table->unsignedInteger('score')->default(0);
            $table->unsignedInteger('correct_count')->default(0);
            $table->unsignedBigInteger('total_time_ms')->default(0);

            $table->string('status')->default('in_progress');

            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['quiz_id', 'fingerprint_hash'], 'uniq_quiz_fingerprint');

            $table->index(['quiz_id', 'status']);
            $table->index(['quiz_id', 'score']);
            $table->index(['device_token_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_attempts');
    }
};
