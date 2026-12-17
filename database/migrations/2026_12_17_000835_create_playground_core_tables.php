<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('system_prompt')->nullable();
            $table->boolean('pinned')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['user_id', 'pinned', 'updated_at']);
        });

        Schema::create('comparisons', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->longText('prompt');
            $table->text('system_prompt')->nullable();
            $table->json('params')->nullable();
            $table->boolean('blind_mode')->default(false);
            $table->unsignedBigInteger('winner_run_id')->nullable()->index();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });

        Schema::create('runs', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('comparison_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('provider', 40);
            $table->string('model', 120);
            $table->string('mode', 32)->default('chat');
            $table->json('params')->nullable();
            $table->longText('prompt');
            $table->longText('response')->nullable();
            $table->json('structured_output')->nullable();
            $table->json('tool_trace')->nullable();
            $table->json('inspector_payload')->nullable();
            $table->string('status', 32)->default('pending');
            $table->string('error_code', 64)->nullable();
            $table->text('error_message')->nullable();
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->decimal('cost_usd', 12, 8)->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->unsignedInteger('first_token_ms')->nullable();
            $table->string('key_source', 32)->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['provider', 'model']);
            $table->index('status');
            $table->index(['conversation_id', 'created_at']);
            $table->index('comparison_id');
        });

        Schema::create('attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('run_id')->constrained()->cascadeOnDelete();
            $table->string('disk', 40)->default('local');
            $table->string('path', 255);
            $table->string('original_name', 255)->default('attachment');
            $table->string('mime', 120);
            $table->unsignedBigInteger('size');
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('runs');
        Schema::dropIfExists('comparisons');
        Schema::dropIfExists('conversations');
    }
};
