<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_providers', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 40)->unique();
            $table->string('name', 100);
            $table->boolean('enabled')->default(true)->index();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('ai_models', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('provider_id')->constrained('ai_providers')->cascadeOnDelete();
            $table->string('model_id', 120);
            $table->string('label', 150);
            $table->json('capabilities');
            $table->unsignedInteger('context_window')->default(128000);
            $table->unsignedInteger('max_output')->default(8192);
            $table->decimal('input_price_per_mtok', 10, 4)->default('0.0000');
            $table->decimal('output_price_per_mtok', 10, 4)->default('0.0000');
            $table->boolean('enabled')->default(true);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_demo_allowed')->default(false);
            $table->date('checked_at')->nullable();
            $table->timestamps();

            $table->unique(['provider_id', 'model_id']);
            $table->index(['provider_id', 'enabled', 'is_default']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_models');
        Schema::dropIfExists('ai_providers');
    }
};
